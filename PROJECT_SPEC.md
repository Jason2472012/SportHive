# PROJECT SPECIFICATION: Sports Venue Booking & Matchmaking Platform

## 1. Project Overview & Core Business Rules
- **Domain:** Multi-sport venue reservation & community matchmaking web/mobile platform.
- **Core Concept:** Users book a full court/field slot, then optionally open a public/semi-public matchmaking session ("Open Room" / "Re-Club") to find additional players and split costs.
- **CRITICAL PAYMENT CONSTRAINT:** 
  - The platform **ONLY** processes primary full-slot booking payments from the primary renter (Organizer) to the Venue.
  - Cost-sharing (patungan) between the Organizer and joined participants in an Open Room happens **OFF-PLATFORM** (manual cash/transfer). The app only displays the estimated contribution amount per person.

---

## 2. Team & Metadata
- Jonathan Valent Waluya (2472010)
- Jason (2472012)
- Ricko (2472017)
- Bryan Christian (2472022)

---

## 3. User Roles & RBAC (Role-Based Access Control)

| Role | Code Name | Responsibilities & Permissions |
| :--- | :--- | :--- |
| **Super Admin** | `SUPER_ADMIN` | Verify/approve Venue Owner registrations; manage master data (sports categories, skill tiers, system configs); view global analytics, activity logs, and user reports. |
| **Venue Owner** | `VENUE_ADMIN` | Manage venue profile (name, address, photos); manage courts/fields grouped by sport; CRUD real-time time slots & dynamic pricing; monitor incoming bookings. |
| **Player (Organizer)** | `PLAYER` (Context: `ORGANIZER`) | Book & pay for full court slots; generate e-ticket; create an Open Room post-booking; set player quota, split-bill info, game type, & skill requirements; Accept/Reject join requests; manage room chat. |
| **Player (Member)** | `PLAYER` (Context: `MEMBER`) | Browse/filter active Open Rooms; preview room & member profiles; send Join Requests; use free Room Chat; rate other players post-match. |

*(Note: `ORGANIZER` and `MEMBER` share the same `PLAYER` base account, differentiated dynamically per booking/room context).*

---

## 4. Functional Modules & Specifications

### A. Master Data & User Profile
- **Auth:** Registration & Login with role assignment (`PLAYER`, `VENUE_ADMIN`, `SUPER_ADMIN`).
- **Sports Master:** Dynamic list of sports (Futsal, Badminton, Basketball, Tennis, Mini Soccer, etc.).
- **User Profile:** Avatar, bio, favorite sports, self-declared skill level per sport (e.g., Beginner, Intermediate, Pro), and aggregated post-match star rating (1.0 - 5.0).

### B. Venue Management (`VENUE_ADMIN`)
- **Facility Hierarchy:** `Venue` -> `Courts/Fields` (e.g., "Lapangan Futsal A", "Court Badminton 1-4") -> `Time Slots`.
- **Slot & Pricing Engine:** Real-time slot generation, manual block/disable (for maintenance/offline bookings), and variable pricing per time slot/day.
- **Booking Dashboard:** Real-time reservation status tracking and revenue/booking recap.

### C. Venue Booking (`PLAYER` - Renter)
- **Catalog & Search:** Filter venues by Sport Type, Location, Date, and Operating Hours.
- **Schedule Grid:** Interactive calendar/time-slot grid showing real-time availability (`AVAILABLE`, `BOOKED`, `DISABLED`).
- **Checkout & E-Ticket:** Full-slot payment processing -> Status updates to `CONFIRMED` -> Generates digital E-Ticket / Booking Proof with unique booking code/QR.

### D. Open Room & Matchmaking (`PLAYER` - Organizer & Member)
- **Room Creation:** Triggered after a `CONFIRMED` booking.
  - **Inputs:** Sport type (inherited), additional player quota needed, contribution fee per player (informational text/number), target skill level, description, and **Game Format**.
  - **Game Formats:** 
    1. `FUN_MATCH` (Casual play, open experience).
    2. `TOURNAMENT` (Structured/competitive format, customizable participant rules).
- **Discovery Feed:** List/grid of active Open Rooms filtered by Sport, Remaining Slots (`> 0`), Location, and Skill Level.
- **Room Preview:** Displays room details, remaining slots, Game Format, and current roster (mini-profiles showing avatar, skill level, and average rating) *before* requesting to join.
- **Join Request Workflow:**
  1. Member clicks "Request Join" -> Status: `PENDING`.
  2. Organizer reviews Member's profile (Skill + Rating) -> Selects `ACCEPTED` or `REJECTED`.
  3. If `ACCEPTED`: Decrement available slots, add Member to Room Roster, grant access to Room Chat.
- **Post-Match Rating System:** After the booking time slot passes (`COMPLETED`), participants can rate each other (1-5 stars) to build community trust and skill compatibility metrics.

### E. Communication & Notifications
- **Room Chat:** Auto-created group chat bound to each `OpenRoom`. Accessible only to the Organizer and `ACCEPTED` Members. Used for technical coordination (e.g., jersey color, equipment).
- **Notification System:** Event-driven alerts for:
  - Join Request received (to Organizer).
  - Join Request `ACCEPTED`/`REJECTED` (to Member).
  - New chat messages in active rooms.
  - Upcoming match schedule reminders.

---

## 5. Suggested Core Database Schema (Entity Relationship)

```text
Users
 ├── id (PK)
 ├── name, email, password_hash, avatar_url
 ├── role (ENUM: SUPER_ADMIN, VENUE_ADMIN, PLAYER)
 └── is_verified (BOOLEAN - for Venue Admins)

PlayerSportProfiles
 ├── id (PK)
 ├── user_id (FK -> Users.id)
 ├── sport_id (FK -> Sports.id)
 ├── skill_level (ENUM: BEGINNER, INTERMEDIATE, ADVANCED, ALL)
 └── avg_rating (FLOAT, default: 0.0)

Sports
 ├── id (PK)
 └── name, icon_url

Venues
 ├── id (PK)
 ├── owner_id (FK -> Users.id)
 ├── name, address, city, description, photos (JSON)
 └── status (ENUM: PENDING, APPROVED, REJECTED)

Courts
 ├── id (PK)
 ├── venue_id (FK -> Venues.id)
 ├── sport_id (FK -> Sports.id)
 └── name (e.g., "Court A")

TimeSlots
 ├── id (PK)
 ├── court_id (FK -> Courts.id)
 ├── date (DATE), start_time (TIME), end_time (TIME)
 ├── price (DECIMAL)
 └── status (ENUM: AVAILABLE, BOOKED, DISABLED)

Bookings
 ├── id (PK)
 ├── booking_code (UNIQUE STRING)
 ├── user_id (FK -> Users.id)
 ├── time_slot_id (FK -> TimeSlots.id)
 ├── total_price (DECIMAL)
 ├── payment_status (ENUM: PENDING, PAID, FAILED, REFUNDED)
 └── created_at

OpenRooms
 ├── id (PK)
 ├── booking_id (FK -> Bookings.id, UNIQUE)
 ├── organizer_id (FK -> Users.id)
 ├── title, description
 ├── game_type (ENUM: FUN_MATCH, TOURNAMENT)
 ├── target_skill (ENUM: ALL, BEGINNER, INTERMEDIATE, ADVANCED)
 ├── max_additional_players (INT)
 ├── cost_per_player (DECIMAL - informational only)
 └── status (ENUM: OPEN, FULL, COMPLETED, CANCELLED)

RoomParticipants
 ├── id (PK)
 ├── room_id (FK -> OpenRooms.id)
 ├── user_id (FK -> Users.id)
 ├── status (ENUM: PENDING, ACCEPTED, REJECTED)
 └── joined_at

ChatMessages
 ├── id (PK)
 ├── room_id (FK -> OpenRooms.id)
 ├── sender_id (FK -> Users.id)
 ├── message (TEXT)
 └── sent_at

PlayerRatings
 ├── id (PK)
 ├── room_id (FK -> OpenRooms.id)
 ├── rater_id (FK -> Users.id)
 ├── ratee_id (FK -> Users.id)
 ├── score (INT 1-5)
 └── comment (TEXT, nullable)

Notifications
 ├── id (PK)
 ├── user_id (FK -> Users.id)
 ├── type (ENUM: JOIN_REQ, REQ_STATUS, NEW_CHAT, REMINDER)
 ├── reference_id (INT - room_id or booking_id)
 ├── message (STRING)
 └── is_read (BOOLEAN)
```

---

## 6. Key State Transitions & Business Logic
1. **Booking Lock:** When a user initiates checkout on a `TimeSlot`, temporarily lock it (`PENDING`) to prevent double-booking. On payment success, mark `TimeSlot.status = BOOKED` and generate `Booking.booking_code`.
2. **Open Room Guard:** An `OpenRoom` can **only** be created if `Booking.payment_status == PAID` and `TimeSlot.date/start_time` is in the future.
3. **Auto-Full Room:** When the count of `RoomParticipants` with `status == ACCEPTED` equals `OpenRooms.max_additional_players`, automatically update `OpenRooms.status = FULL` and hide from active matchmaking searches.
4. **Chat Access Control:** Middleware must verify `user_id == OpenRoom.organizer_id` OR `RoomParticipants(room_id, user_id).status == ACCEPTED` before allowing read/write on `ChatMessages`.

---

## 7. Codebase Terminology & Schema Mapping Notes
- **Role Naming:** `VENUE_ADMIN` in this spec is implemented as `VENUE_OWNER` across routes, middleware (`EnsureUserIsVenueOwner`), and `users.role`. Venue approval is tracked on `venues.validation_status` (`PENDING`, `APPROVED`, `REJECTED`).
- **OpenRoom Enum Values:** `open_rooms.type` uses `FUN` (mapped from `FUN_MATCH`) and `TOURNAMENT`; `open_rooms.status` uses `OPEN`, `FULL`, `CLOSED`, `CANCELLED`.
- **TimeSlot Status Values:** `time_slots.status` uses `AVAILABLE`, `HELD` (temporary booking lock), `BOOKED`, and `OFF` (disabled/blocked by Venue Owner).