# Roadmap

One step per working day. Each step ships as its own commit.

## Phase 1: Foundation
- [x] Laravel 13 API, PostgreSQL and Redis with Docker Compose
- [x] Sanctum SPA authentication: register, login, logout, current user
- [x] Workspaces (tenants): model, migration, owner on registration
- [ ] Workspace membership with roles (owner, admin, agent)
- [ ] Tenant scoping: middleware that resolves the current workspace and a global scope for tenant models
- [ ] Invitations by email with signed links (Mailpit locally)
- [ ] Policies for workspace roles

## Phase 2: Tickets
- [ ] Contacts (customers) per workspace
- [ ] Tickets: status, priority, subject, contact, assignee
- [ ] Ticket messages (public replies) and internal notes
- [ ] Tags and ticket filtering with query parameters
- [ ] API resources and pagination for tickets and messages
- [ ] Ticket events (TicketCreated, TicketAssigned, TicketReplied) and an activity log
- [ ] SLA policies and a scheduled job that flags overdue tickets

## Phase 3: Channels and webhooks
- [ ] Inbound webhook endpoint with HMAC signature verification
- [ ] Idempotency keys and deduplication of inbound events
- [ ] Queued job that turns an inbound message into a ticket or reply
- [ ] WhatsApp Cloud API channel: receive messages
- [ ] WhatsApp Cloud API channel: send replies from a queued job
- [ ] Inbound email channel
- [ ] Outbound webhooks to customer endpoints with signing and retries with backoff
- [ ] Laravel Horizon setup and queue configuration

## Phase 4: Frontend (React SPA)
- [ ] Vite + React + TypeScript + Tailwind setup in web/
- [ ] Auth pages with Sanctum cookies
- [ ] Workspace switcher and layout
- [ ] Inbox: ticket list with filters (TanStack Query)
- [ ] Ticket detail: conversation, reply box, internal notes
- [ ] Real-time inbox updates with Laravel Reverb and Echo
- [ ] Settings: members, invitations, channels

## Phase 5: Billing and reports
- [ ] Stripe subscriptions with Laravel Cashier (test mode)
- [ ] Plan limits per workspace (agents, channels)
- [ ] Stripe webhook handling
- [ ] Reports API: first response time, resolution time, volume
- [ ] Reports dashboard in React

## Phase 6: Shipping
- [ ] Production Dockerfiles for API and web
- [ ] Demo seeder with realistic data
- [ ] Screenshots and demo link in README
