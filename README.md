# Relaydesk

Relaydesk is a multi-tenant customer support platform. Each company (tenant) gets its own workspace where agents receive conversations from WhatsApp, email and a website widget, turn them into tickets, assign them, and answer from a single inbox.

The backend is a Laravel API built around queues and events: inbound messages arrive through signed webhooks, are deduplicated and processed by background jobs, and every change is broadcast to the agents' inbox in real time. The frontend is a React SPA.

## Features (in progress, see [ROADMAP.md](ROADMAP.md))

- **Multi-tenancy**: workspaces with isolated data, roles (owner, admin, agent) and invitations
- **Authentication**: Laravel Sanctum SPA authentication
- **Tickets**: statuses, priorities, tags, assignment, internal notes, SLA timers
- **Channels**: WhatsApp Cloud API, inbound email and a web chat widget
- **Webhooks**: HMAC-signed inbound and outbound webhooks with idempotency keys and retries
- **Queues**: Redis queues monitored with Laravel Horizon
- **Billing**: Stripe subscriptions (test mode) with plan limits per workspace
- **Real time**: inbox updates over WebSockets (Laravel Reverb)
- **Reports**: first response time, resolution time and volume per agent and channel

## Stack

| Layer | Technology |
|---|---|
| API | PHP 8.3, Laravel 13, Sanctum, Horizon, Reverb |
| Database | PostgreSQL 16 |
| Cache and queues | Redis 7 |
| Frontend | React, TypeScript, Vite, TanStack Query, Tailwind CSS |
| Payments | Stripe (Laravel Cashier) |
| Infrastructure | Docker Compose |

## Repository layout

```
api/    Laravel API
web/    React SPA (coming soon)
docker-compose.yml
```

## Running locally

Requirements: Docker, PHP 8.3 and Composer.

```bash
docker compose up -d            # PostgreSQL, Redis and Mailpit
cd api
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate
php artisan serve
```

The API runs at http://localhost:8000 and Mailpit at http://localhost:8025.

## API

Authentication uses Laravel Sanctum's cookie-based SPA flow: the React app calls `GET /sanctum/csrf-cookie` once, then sends credentials with the `X-XSRF-TOKEN` header. The API keeps a regular Laravel session, so no tokens are stored in the browser.

| Method | Endpoint | Description |
|---|---|---|
| POST | `/api/auth/register` | Create an account with its first workspace and start a session |
| POST | `/api/auth/login` | Log in (throttled per email and IP) |
| POST | `/api/auth/logout` | End the session |
| GET | `/api/user` | Current authenticated user and their current workspace |
| GET | `/api/workspaces` | Workspaces the user belongs to, with their role |
| POST | `/api/workspaces` | Create a workspace |
| PATCH | `/api/workspaces/{id}` | Rename or change the timezone (owner and admin) |
| DELETE | `/api/workspaces/{id}` | Soft delete the workspace (owner only) |
| PUT | `/api/workspaces/{id}/switch` | Set the current workspace |
| GET | `/api/workspace` | The workspace the request runs in, with the user's role |
| GET | `/api/workspace/invitations` | Pending invitations (owner and admin) |
| POST | `/api/workspace/invitations` | Invite an email as admin or agent; re-inviting replaces the pending one |
| DELETE | `/api/workspace/invitations/{id}` | Revoke an invitation |
| POST | `/api/invitations/{id}/accept` | Accept an invitation (signed URL from the email) |
| GET | `/api/contacts?q=&per_page=` | Contacts of the current workspace, searchable and paginated |
| POST | `/api/contacts` | Create a contact |
| GET | `/api/contacts/{id}` | Show a contact |
| PATCH | `/api/contacts/{id}` | Update a contact |
| DELETE | `/api/contacts/{id}` | Delete a contact (owner and admin) |
| GET | `/api/tickets` | Tickets of the current workspace, newest first |
| POST | `/api/tickets` | Open a ticket for a contact, optionally assigned to a member |
| GET | `/api/tickets/{id}` | Show a ticket |
| PATCH | `/api/tickets/{id}` | Change subject, status, priority or assignee |
| GET | `/api/tickets/{id}/messages` | Ticket conversation: customer messages, replies and internal notes |
| POST | `/api/tickets/{id}/messages` | Reply to the customer (`type=reply`) or add an internal note (`type=note`) |

A reply from the team sets `first_response_at` and moves an open ticket to `pending`; a customer message reopens it. Internal notes never change the ticket and are never sent to the customer.

Tickets get a sequential number per workspace (#1, #2...), assigned under a row lock on the workspace so two tickets never share a number.
| GET | `/api/workspaces/{id}/members` | Members and their roles |
| PATCH | `/api/workspaces/{id}/members/{user}` | Change a member's role (owner and admin only) |
| DELETE | `/api/workspaces/{id}/members/{user}` | Remove a member (owner and admin only) |

Workspaces are exposed by a ULID (`id`), never by their internal numeric key. Each member has one role per workspace: `owner`, `admin` or `agent`. The owner can't be demoted or removed.

### Multi-tenancy

Tenant routes run behind the `workspace` middleware. It resolves the workspace from the `X-Workspace` header (a workspace ULID) or, when the header is absent, from the user's current workspace, and checks that the user is a member. A workspace that doesn't exist and one the user can't access both return 404, so ids can't be probed.

Models that live inside a workspace use the `BelongsToWorkspace` trait: a global scope limits every query to the current workspace and new records get its `workspace_id` automatically. Queued jobs and commands can run inside a workspace with `CurrentWorkspace::runAs()`.

### Roles and permissions

Authorization lives in Laravel policies (`WorkspacePolicy`, `WorkspaceInvitationPolicy`), not in controllers.

| Action | Owner | Admin | Agent |
|---|---|---|---|
| View workspace and members | ✓ | ✓ | ✓ |
| Change settings | ✓ | ✓ | |
| Delete workspace | ✓ | | |
| Invite or manage agents | ✓ | ✓ | |
| Invite, promote or manage admins | ✓ | | |
| Leave the workspace | | ✓ | ✓ |

Nobody can change their own role, and the owner can't be demoted or removed. People outside the workspace get a 404, never a 403.

### Invitations

Owners and admins invite people by email. The email (queued, sent through Mailpit locally) links to the SPA, which calls a temporary signed API URL to accept. The signature expires with the invitation after 7 days, the link only works for the invited address, and accepting locks the row so a link can't be used twice.

## License

MIT
