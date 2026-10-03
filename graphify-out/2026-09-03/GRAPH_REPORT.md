# Graph Report - api-server  (2026-09-03)

## Corpus Check
- 73 files · ~394,140 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 511 nodes · 732 edges · 39 communities (19 shown, 20 thin omitted)
- Extraction: 92% EXTRACTED · 8% INFERRED · 0% AMBIGUOUS · INFERRED: 56 edges (avg confidence: 0.8)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `c3826064`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Controller
- RapiEntityController
- RapiEntityModel
- TrackingSupport
- Fungsi
- IncidentsController
- ModelNew
- BaseDatabaseStrategy
- IncidentReportsController
- IncidentImpact
- DB
- require
- 2026_05_11_rapi_mock_data.sql
- IncidentMediaController
- LogController
- FilterProcessor
- RAPI API Response Reference
- UsersController
- TrackingUnitsController
- TrackingDispatchController
- TrackingAssignmentsController
- TrackingPositionController
- TrackingSosController
- 2026_09_03_tracking_mvp.sql
- TrackingLiveController
- TrackingSessionController
- TrackingNearestController
- TrackingUnitStatusController
- Master

## God Nodes (most connected - your core abstractions)
1. `Controller` - 68 edges
2. `TrackingSupport` - 53 edges
3. `IncidentReportsController` - 26 edges
4. `IncidentsController` - 25 edges
5. `ModelNew` - 24 edges
6. `RapiEntityController` - 23 edges
7. `Fungsi` - 20 edges
8. `Crud` - 19 edges
9. `RapiEntityModel` - 16 edges
10. `IncidentImpact` - 14 edges

## Surprising Connections (you probably didn't know these)
- `IncidentMediaController` --inherits--> `Controller`  [EXTRACTED]
  app/Controller/IncidentMediaController.php → app/Controller.php
- `IncidentReportsController` --inherits--> `Controller`  [EXTRACTED]
  app/Controller/IncidentReportsController.php → app/Controller.php
- `IncidentStatusController` --inherits--> `Controller`  [EXTRACTED]
  app/Controller/IncidentStatusController.php → app/Controller.php
- `LogController` --inherits--> `Controller`  [EXTRACTED]
  app/Controller/LogController.php → app/Controller.php
- `RapiEntityController` --inherits--> `Controller`  [EXTRACTED]
  app/Controller/RapiEntityController.php → app/Controller.php

## Import Cycles
- None detected.

## Communities (39 total, 20 thin omitted)

### Community 1 - "RapiEntityController"
Cohesion: 0.05
Nodes (10): ActivityLogsController, CustomMarkersController, CustomMarkerTypesController, EvacuationPointsController, NeedDistributionHistoryController, NeedsController, PhotosController, RapiEntityController (+2 more)

### Community 2 - "RapiEntityModel"
Cohesion: 0.06
Nodes (12): ActivityLog, CustomMarker, CustomMarkerType, EvacuationPoint, Incident, Need, NeedDistributionHistory, Photo (+4 more)

### Community 4 - "Fungsi"
Cohesion: 0.07
Nodes (3): Crud, Fungsi, Model

### Community 7 - "BaseDatabaseStrategy"
Cohesion: 0.09
Nodes (6): BaseDatabaseStrategy, ContactFilterStrategy, DeviceFilterStrategy, KaryawanFilterStrategy, PeriodeFilterStrategy, ProdukFilterStrategy

### Community 10 - "DB"
Cohesion: 0.09
Nodes (6): DB, JenisFilterStrategy, StatusFilterStrategy, Upload, DateTime, PhpOffice\PhpSpreadsheet\Worksheet\Worksheet

### Community 11 - "require"
Cohesion: 0.11
Nodes (17): description, homepage, name, require, clancats/hydrahon, eftec/bladeone, firebase/php-jwt, loilo/fuse (+9 more)

### Community 12 - "2026_05_11_rapi_mock_data.sql"
Cohesion: 0.15
Nodes (12): `activity_logs`, `custom_marker_types`, `custom_markers`, `evacuation_points`, `incidents`, `log`, `need_distribution_history`, `needs` (+4 more)

### Community 25 - "RAPI API Response Reference"
Cohesion: 0.33
Nodes (5): Auth, CRUD Format, IndexApi Format, Next.js BFF Member Enrichment, RAPI API Response Reference

### Community 32 - "2026_09_03_tracking_mvp.sql"
Cohesion: 0.29
Nodes (6): `tracking_dispatches`, `tracking_positions`, `tracking_sessions`, `tracking_sos_alerts`, `tracking_unit_assignments`, `tracking_units`

## Knowledge Gaps
- **38 isolated node(s):** `name`, `description`, `homepage`, `type`, `tightenco/collect` (+33 more)
  These have ≤1 connection - possible missing edges or undocumented components.
- **20 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `RapiEntityController`, `TrackingLiveController`, `TrackingNearestController`, `TrackingSessionController`, `TrackingUnitStatusController`, `IncidentReportsController`, `IncidentImpact`, `DB`, `IncidentMediaController`, `LogController`, `TrackingUnitsController`, `TrackingDispatchController`, `TrackingAssignmentsController`, `TrackingPositionController`, `TrackingSosController`?**
  _High betweenness centrality (0.585) - this node is a cross-community bridge._
- **Why does `RapiEntityController` connect `RapiEntityController` to `Controller`, `UsersController`, `IncidentsController`?**
  _High betweenness centrality (0.229) - this node is a cross-community bridge._
- **Why does `ModelNew` connect `ModelNew` to `DB`, `RapiEntityModel`?**
  _High betweenness centrality (0.189) - this node is a cross-community bridge._
- **Are the 30 inferred relationships involving `TrackingSupport` (e.g. with `.create()` and `.CRUD()`) actually correct?**
  _`TrackingSupport` has 30 INFERRED edges - model-reasoned connections that need verification._
- **What connects `name`, `description`, `homepage` to the rest of the system?**
  _38 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Controller` be split into smaller, more focused modules?**
  _Cohesion score 0.07197763801537387 - nodes in this community are weakly interconnected._
- **Should `RapiEntityController` be split into smaller, more focused modules?**
  _Cohesion score 0.049494949494949494 - nodes in this community are weakly interconnected._