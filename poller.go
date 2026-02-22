package main

import (
	"bytes"
	"encoding/json"
	"flag"
	"fmt"
	"io"
	"log"
	"net/http"
	"net/url"
	"os"
	"strings"
	"time"
)

const (
	// Mock server base URL
	mockServer = "https://mock-simulation.omts.in"
	
	// Webhook authentication header and token
	webhookHeader = "X-Webhook-Token"
	webhookToken  = "secret123"
)

// Message represents the webhook payload structure
type Message struct {
	Object  string  `json:"object"`
	Entry   []Entry `json:"entry"`
	Webhook *string `json:"/webhook"`
}

// Entry represents an entry in the webhook payload
type Entry struct {
	Time      int64       `json:"time"`
	ID        string      `json:"id"`
	Messaging []Messaging `json:"messaging"`
}

// Messaging represents messaging data in the webhook
type Messaging struct {
	Sender    Participant `json:"sender"`
	Recipient Participant `json:"recipient"`
	Timestamp int64       `json:"timestamp"`
	Message   MessageData `json:"message"`
}

// Participant represents sender or recipient
type Participant struct {
	ID string `json:"id"`
}

// MessageData represents the actual message content
type MessageData struct {
	MID  string `json:"mid"`
	Text string `json:"text"`
}

// PendingResponse represents the response from /messages/pending endpoint
type PendingResponse struct {
	Messages []json.RawMessage `json:"messages"`
}

// Config holds the poller configuration
type Config struct {
	Token    string
	Target   string
	Interval int
}

// HTTPClient interface for easier testing and abstraction
type HTTPClient struct {
	client  *http.Client
	apiKey  string
	baseURL string
}

// NewHTTPClient creates a new HTTP client with authentication
func NewHTTPClient(apiKey string) *HTTPClient {
	return &HTTPClient{
		client: &http.Client{
			Timeout: 10 * time.Second,
		},
		apiKey:  apiKey,
		baseURL: mockServer,
	}
}

// FetchPendingMessages retrieves pending messages from the mock server
// Returns the messages array and any error encountered
func (c *HTTPClient) FetchPendingMessages() ([]json.RawMessage, error) {
	req, err := http.NewRequest("GET", c.baseURL+"/messages/pending", nil)
	if err != nil {
		return nil, fmt.Errorf("failed to create request: %w", err)
	}

	req.Header.Set("X-Api-Key", c.apiKey)

	resp, err := c.client.Do(req)
	if err != nil {
		return nil, fmt.Errorf("connection error: %w", err)
	}
	defer resp.Body.Close()

	if resp.StatusCode != http.StatusOK {
		body, _ := io.ReadAll(resp.Body)
		return nil, fmt.Errorf("server returned status %d: %s", resp.StatusCode, string(body))
	}

	var pendingResp PendingResponse
	if err := json.NewDecoder(resp.Body).Decode(&pendingResp); err != nil {
		return nil, fmt.Errorf("failed to decode response: %w", err)
	}

	return pendingResp.Messages, nil
}

// ForwardWebhook sends a webhook payload to the target Laravel app
// Returns the HTTP status code and any error encountered
func (c *HTTPClient) ForwardWebhook(targetURL string, payload json.RawMessage) (int, error) {
	// Build the complete webhook URL properly handling both http and https
	webhookURL, err := buildWebhookURL(targetURL)
	if err != nil {
		return 0, fmt.Errorf("invalid target URL: %w", err)
	}

	req, err := http.NewRequest("POST", webhookURL, bytes.NewBuffer(payload))
	if err != nil {
		return 0, fmt.Errorf("failed to create request: %w", err)
	}

	req.Header.Set("Content-Type", "application/json")
	req.Header.Set(webhookHeader, webhookToken)

	resp, err := c.client.Do(req)
	if err != nil {
		return 0, fmt.Errorf("connection error: %w", err)
	}
	defer resp.Body.Close()

	return resp.StatusCode, nil
}

// buildWebhookURL constructs the full webhook URL from a base target URL
// Handles both http and https schemes, and properly joins paths
func buildWebhookURL(targetURL string) (string, error) {
	// Ensure the target URL has a scheme
	if !strings.HasPrefix(targetURL, "http://") && !strings.HasPrefix(targetURL, "https://") {
		targetURL = "http://" + targetURL
	}

	// Parse the base URL
	baseURL, err := url.Parse(targetURL)
	if err != nil {
		return "", err
	}

	// Join the path with /api/webhook
	baseURL.Path = strings.TrimSuffix(baseURL.Path, "/") + "/api/webhook"

	return baseURL.String(), nil
}

// ExtractMessageInfo extracts relevant information from message payload for logging
// Returns channel, sender_id, and message text
func extractMessageInfo(payload json.RawMessage) (string, string, string) {
	var msg Message
	if err := json.Unmarshal(payload, &msg); err != nil {
		return "unknown", "?", ""
	}

	channel := msg.Object
	if channel == "" {
		channel = "unknown"
	}

	senderID := "?"
	text := ""

	if len(msg.Entry) > 0 && len(msg.Entry[0].Messaging) > 0 {
		messaging := msg.Entry[0].Messaging[0]
		senderID = messaging.Sender.ID
		text = messaging.Message.Text
	}

	return channel, senderID, text
}

// Poll continuously fetches pending messages and forwards them as webhooks
// This is the main polling loop that runs indefinitely
func poll(config Config) {
	client := NewHTTPClient(config.Token)

	fmt.Printf("[Poller] Started. Polling %s every %ds\n", mockServer, config.Interval)
	fmt.Printf("[Poller] Forwarding webhooks to %s/api/webhook\n", config.Target)
	fmt.Println(string(bytes.Repeat([]byte("-"), 50)))

	ticker := time.NewTicker(time.Duration(config.Interval) * time.Second)
	defer ticker.Stop()

	for range ticker.C {
		messages, err := client.FetchPendingMessages()
		if err != nil {
			log.Printf("[!] Cannot reach mock server at %s. Retrying... Error: %v", mockServer, err)
			continue
		}

		if len(messages) == 0 {
			continue
		}

		for _, payload := range messages {
			channel, senderID, text := extractMessageInfo(payload)

			statusCode, err := client.ForwardWebhook(config.Target, payload)
			if err != nil {
				if isConnectionError(err) {
					log.Printf("[!] Cannot reach %s. Is your Laravel app running?", config.Target)
				} else {
					log.Printf("[!] Error forwarding message: %v", err)
				}
				continue
			}

			if statusCode == http.StatusOK {
				fmt.Printf("[✓] [%s] %s: \"%s\"\n", getChannelDisplay(channel), senderID, text)
			} else {
				fmt.Printf("[✗] [%s] %s: webhook returned %d\n", getChannelDisplay(channel), senderID, statusCode)
			}
		}
	}
}

// isConnectionError checks if the error is a connection-related error
func isConnectionError(err error) bool {
	if err == nil {
		return false
	}
	errStr := err.Error()
	return bytes.Contains([]byte(errStr), []byte("connection refused")) ||
		bytes.Contains([]byte(errStr), []byte("connection error"))
}

// getChannelDisplay returns uppercase channel name for display
// Maps "page" to "FACEBOOK" for better readability
func getChannelDisplay(channel string) string {
	if channel == "" {
		return "UNKNOWN"
	}
	
	// Normalize to lowercase for comparison
	normalized := string(bytes.ToLower([]byte(channel)))
	
	if normalized == "page" {
		return "FACEBOOK"
	}
	
	return string(bytes.ToUpper([]byte(channel)))
}

// parseFlags parses command-line arguments and returns configuration
// Exits the program if required flags are missing
func parseFlags() Config {
	token := flag.String("token", "", "Your assigned intern token (required)")
	target := flag.String("target", "http://localhost:8000", "Your Laravel app base URL")
	interval := flag.Int("interval", 5, "Poll interval in seconds")

	flag.Usage = func() {
		fmt.Fprintf(os.Stderr, "Intern Evaluation - Webhook Poller\n")
		fmt.Fprintf(os.Stderr, "====================================\n")
		fmt.Fprintf(os.Stderr, "Polls the mock server for pending messages and forwards them\n")
		fmt.Fprintf(os.Stderr, "as webhook POSTs to your local Laravel app.\n\n")
		fmt.Fprintf(os.Stderr, "Usage:\n")
		fmt.Fprintf(os.Stderr, "  %s --token <your_token> --target http://localhost:8000\n\n", os.Args[0])
		fmt.Fprintf(os.Stderr, "Arguments:\n")
		flag.PrintDefaults()
	}

	flag.Parse()

	if *token == "" {
		fmt.Fprintf(os.Stderr, "Error: --token is required\n\n")
		flag.Usage()
		os.Exit(1)
	}

	return Config{
		Token:    *token,
		Target:   *target,
		Interval: *interval,
	}
}

func main() {
	config := parseFlags()
	poll(config)
}
