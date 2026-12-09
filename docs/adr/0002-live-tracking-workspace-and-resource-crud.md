# ADR 0002: Live Tracking 4-Tab Workspace, Unit Lifecycle CRUD, & Personnel Roster Management

- **Status**: Accepted
- **Date**: 2026-12-09
- **Context**: Mirrors `front-end-rapi/docs/adr/0002-live-tracking-workspace-and-resource-crud.md`.

## Backend Contract Decisions

1. **`TrackingUnitsController`**:
   - `IndexApi` supports `includeInactive=1` (or `active=all|1|0`) so admin UI can list and reactivate archived units. Default remains active-only (`isActive = 1`).
   - `CRUD` `DELETE` supports optional `permanent: true` in request body/params. Permanent delete is rejected (`422`) unless the unit is already archived (`isActive = 0`) and has no active sessions, dispatches, SOS alerts, or assignments.
2. **`TrackingAssignmentsController`**:
   - `IndexApi` joins `tracking_units` (`unitCode`, `unitName`) and `users` (`email`) to enrich roster views without N+1 calls.
   - `CRUD` `PUT` supports updating `unitId` (verifying target unit is active) for atomic personnel reassignment between units.
3. **Single Clock**:
   - All timestamps continue to use `TrackingSupport::now()` (`Asia/Jakarta`), never SQL `NOW()`.
