
# AGENTS.md — RENT-ALL Project Instructions

## 1. Project Identity

Project: RENT-ALL
Type: Web-based equipment rental platform
Framework: Laravel 13
PHP: 8.4
Database: MySQL 8.4

RENT-ALL connects equipment owners with people who need to rent equipment.

The application has three interfaces:
- Public Interface
- Owner Dashboard
- Admin Dashboard

## 2. Technology Stack

Backend:
- Laravel 13
- PHP 8.4
- MySQL 8.4
- Laravel Session Authentication
- Middleware and Laravel Policies
- Modular Monolith architecture
- Service Layer for complex business logic

Frontend:
- Blade Templates
- Blade Components
- Tailwind CSS 4
- Alpine.js 3
- Vite
- Inter Typography
- Lucide Icons

Image Processing:
- Intervention Image
- WebP output
- Laravel public storage

Caching:
- Laravel File Cache

Testing:
- PHPUnit or the testing framework configured by Laravel
- Feature Tests
- Unit Tests

## 3. Architecture Rules

Use Modular Monolith architecture.

Separate responsibilities between:
- Controllers
- Services
- Models
- Form Requests
- Policies
- Middleware
- Blade Components

Controllers must remain thin.

Complex business logic belongs in Service Classes.

Do not place complex business logic inside Blade templates.

Use Laravel Eloquent relationships appropriately.

Use dependency injection where appropriate.

Avoid unnecessary abstractions and overengineering.

## 4. Database Rules

MySQL is the primary database.

Use:
- InnoDB
- utf8mb4
- Foreign keys
- Appropriate indexes
- Explicit constraints

IMPORTANT:

The approved RENT-ALL ERD and database specification
are the source of truth.

Do not independently redesign:
- Tables
- Columns
- Primary keys
- Foreign keys
- Relationships
- Database constraints

Do not run migrate:fresh or destructive database
commands without explicit user approval.

Preserve historical rental records when equipment
is permanently deleted.

Rental records must retain an equipment-name snapshot.

Rental records must not store rental prices.

## 5. Authentication and Authorization

Use Laravel Session Authentication.

Login uses email.

Email is required during registration.

Full name is optional.

Username follows the approved restricted policy.

Password minimum length is 8 characters.

Remember Me is supported.

After registration, redirect users to login.

Password reset token validity: 60 minutes.

Revoke existing sessions after password reset.

Forgot Password responses must not reveal whether
an email address exists.

Use middleware and Laravel Policies for authorization.

Never rely exclusively on frontend authorization.

## 6. Business Rules

### Owner Accounts

When an account is deactivated:
- Its listings remain stored.
- Its listings must not appear in public catalog.

### Equipment Listings

Listing statuses include the approved application states.

Archived listings cannot be republished.

To publish an archived listing again, the owner must
create a new listing and upload the equipment again.

Suspended listings are read-only for their owners.

Unavailable listings remain selectable for historical
rental record purposes.

Suspended listings cannot be selected for new rental records.

### Rental Records

Rental statuses:
- Planned
- Ongoing
- Completed
- Cancelled

Owners manually update rental statuses.

Rental status transitions must follow approved rules.

Rental records must store renter name.

Renter WhatsApp number is optional.

Rental prices must never be recorded.

Owners may permanently delete their own rental records
after confirmation.

Archived listings may be selected for historical records.

Deleted equipment must not destroy existing rental records.

### Categories

Categories use a two-level hierarchy.

Categories already used by listings cannot be deleted.

Use category deactivation instead.

### Regions

Regions use hierarchical relationships.

Permanent deletion is prohibited.

Parent deactivation must respect the approved
cascade-effective behavior.

Editing a parent must not move used child regions.

### Audit Logs

Audit scope:
- Admin activities
- Owner activities

Authentication logging:
- Successful authentication only.

Store old and new values as JSON.

Record changes only.

Audit log details use a drawer interface.

## 7. UI/UX Design System

Brand personality:
- Friendly
- Modern
- Approachable

Visual direction:
- Orange color palette
- Inter typography
- Rounded modern components
- Light mode only
- Minimal animation

Do not introduce dark mode.

Avoid unnecessary visual effects.

Use consistent spacing, typography, colors,
border radius and component styles.

### Component Standards

Buttons:
- Solid primary
- Subtle secondary

Forms:
- Floating labels

Modals:
- Responsive small, medium and large widths
- Enhanced confirmation for destructive actions

Toast:
- Top-right on desktop
- Top-center on mobile
- Use Laravel flash session messages

## 8. Layout Standards

Public:
- Sticky navigation
- Adaptive content width

Owner:
- Fixed sidebar
- Adaptive content width

Admin:
- Fixed sidebar
- Adaptive content width

Use responsive layouts.

Preserve approved mobile navigation and
responsive behavior.

## 9. Interaction Standards

Catalog search:
- Hybrid search behavior

Form validation:
- On blur and on submit

Success feedback:
- Toast and redirect

Destructive actions:
- Enhanced confirmation modal

Listing availability:
- Instant toggle with server-side validation

Use Alpine.js for lightweight interactions.

Avoid unnecessary JavaScript dependencies.

## 10. Green Software Engineering

Apply green coding practices throughout development.

Images:
- Prefer WebP
- Resize images appropriately
- Compress images
- Lazy-load below-the-fold images
- Avoid unnecessarily large image downloads

Database:
- Avoid N+1 queries
- Use eager loading where appropriate
- Select only necessary columns
- Add appropriate indexes
- Paginate large datasets

Frontend:
- Minimize JavaScript
- Avoid unnecessary requests
- Avoid excessive animations
- Use production asset builds

Caching:
- Use Laravel File Cache where beneficial
- Avoid caching frequently changing data
  without appropriate invalidation.

## 11. Coding Standards

Follow Laravel conventions.

Use:
- Clear class names
- Meaningful variable names
- Small and focused methods
- Consistent formatting
- Explicit validation
- Appropriate error handling

Avoid:
- Duplicate code
- Unnecessary dependencies
- Overly complex implementations
- Unnecessary database queries
- Hardcoded business rules in views

## 12. Security

Never expose:
- Database passwords
- APP_KEY
- Environment secrets
- Sensitive user information

Never commit .env.

Validate all user input.

Validate image uploads on the server.

Protect against unauthorized access.

Use CSRF protection.

Use mass-assignment protection.

Do not trust client-side validation alone.

## 13. Codex Working Instructions

Before modifying files:

1. Inspect the existing project structure.
2. Read this AGENTS.md.
3. Inspect relevant existing implementations.
4. Identify dependencies and potential conflicts.
5. Follow approved project specifications.

When implementing a task:

1. Work only within the requested scope.
2. Reuse existing components.
3. Follow established architecture.
4. Avoid unrelated modifications.
5. Run relevant tests.
6. Report modified files.
7. Report test results.
8. Report unresolved issues.

Do not claim tests passed unless they were executed.

Do not independently change approved business rules,
database specifications or UI/UX decisions.

If a specification conflict exists:
- Stop the conflicting implementation.
- Explain the conflict.
- Ask for clarification.

Do not install additional dependencies without
explaining their purpose and obtaining approval.

## 14. Git Rules

Use meaningful commit messages.

Recommended prefixes:
- feat:
- fix:
- refactor:
- style:
- test:
- docs:
- chore:

Do not commit:
- .env
- Credentials
- Generated secrets
- Unnecessary temporary files

## 15. Development Environment

Primary development OS: Windows.

Use PowerShell-compatible commands.

Local development must work without paid infrastructure.

Prefer lightweight and maintainable solutions.

Production deployment must remain budget-conscious.
