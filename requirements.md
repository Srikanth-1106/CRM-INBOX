# CRM Inbox Project

Build a simplified CRM inbox that receives messages from Instagram/Facebook contacts (simulated), stores conversations, and should able to send response from our system to contact (simulated send endpoint).

**Stack:** Laravel + MongoDB + Any UI (React/Javascript/HTML)

**Time Constraint:** Complete within 10 hours

---

## Requirements

**UI Features:**
- List conversations with contact name and channel badge
- Search contacts or conversations by name/message content
- View conversation messages
- Send replies (auto-response appears in ~5s)
- Tag contacts
- All UI-backend communication via REST API

---

## Architecture

**1. Mock Server** (Hosted at `https://mock-simulation.omts.in`)
   - Generates inbound messages from simulated Instagram/Facebook contacts
   - Provides contact profile data
   - Handles reply simulation

**2. Poller** (Run locally)
   - Polls mock server for new messages
   - Forwards them as webhook POSTs to your Laravel app

---

## Mock Server API

Base URL: `https://mock-simulation.omts.in`  
Auth: `X-Api-Key: {your_assigned_token}`

| Method | Endpoint | Usage | Description |
|--------|----------|-------|-------------|
| `GET` | `/profile/{sender_id}` | Your Laravel app | Get contact profile |
| `POST` | `/send` | Your Laravel app | Send reply (triggers auto-response) |

**POST /send payload:**
```json
{
  "sender_id": "ig_52e5c8ecf7",
  "message": "Good to hear that"
}
```

---

## Poller Setup

**Option 1: Use Python Script (Recommended)**
```bash
# Install dependency
pip install requests

# Run the poller
python intern-mock-server/poller.py --token <your_token> --target http://localhost:8000
```

**Option 2: Download Pre-built Binaries**
- Linux: https://omts.in/public/mock_helpers/poller-linux-amd64
- Windows: https://omts.in/public/mock_helpers/poller-windows-amd64.exe

**Note:** Binaries are legitimate unsigned files, not viruses. You can also build from source using `poller.go` if preferred.

**Run Binary:**
```bash
# Linux
./poller-linux-amd64 --token <your_token> --target http://localhost:8000

# Windows
poller-windows-amd64.exe --token <your_token> --target http://localhost:8000
```

The poller forwards inbound messages to your Laravel webhook endpoint. Keep it running during development.

---

## Expected Outcome

**Deliverables:**
- Working Laravel application with MongoDB integration
- REST API endpoints for:
  - Receiving webhook messages from poller
  - Fetching conversation list
  - Retrieving conversation messages
  - Sending replies to contacts
  - Managing contact tags
- Functional UI that displays:
  - Conversation list with contact names and channel badges (Instagram/Facebook)
  - Individual conversation view with message history
  - Reply interface with auto-response simulation
  - Contact tagging system
- Clean, maintainable code structure
- Proper error handling and input sanitization

**Note:** Unit testing is optional

