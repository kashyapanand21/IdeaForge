
# IdeaForge

A team-based platform for capturing startup/project ideas, discussing and validating them with your team, and tracking hackathons you're participating in — from "interested" all the way to results.

Built as a learning project to go deeper into Laravel + Inertia + React + TypeScript, using it to build something real instead of tutorial-following.

## Stack

- PHP 8.5, Laravel 13
- Inertia.js v3 + React 19 + TypeScript
- Tailwind v4
- Pest v4 for tests
- MySQL

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run dev
```

Run the test suite:

```bash
php artisan test --compact
```

## What's actually done vs. what's still mock

This is a work-in-progress project, so some pages are wired to real data and some are still frontend mockups. Don't judge the whole app by the mock ones.

**Fully working (real backend + real frontend):**

- Auth (register, login, password reset, email verification)
- Ideas — create, edit, share to team, comment, vote, pin, change status
- Notifications
- Hackathon tracker backend — create/manage hackathons and milestones, policies for team-based permissions
- Team activity feed — logs idea status changes, comments, votes, team joins
- Dashboard — upcoming deadlines (hackathons + milestones merged), ideas summary (personal + team), notifications preview, team activity feed

**Backend done, frontend still mock data:**

- `hackathons/index.tsx` and `hackathons/show.tsx` — pages exist but are still using hardcoded sample data, not the real controller output yet

## Notes for anyone poking around the code

- Uses attribute-based `#[Fillable([...])]` instead of the old `protected $fillable` syntax
- Activity log denormalizes a small data snapshot (title, user name, etc.) into each entry instead of relying on live relations, so the feed doesn't break if the referenced idea/comment gets deleted later
- Private ideas never show up in the team activity feed — that's intentional, not a bug
- SSR is set up via a dedicated `resources/js/ssr.tsx` (separate from the client-only `app.tsx`)
