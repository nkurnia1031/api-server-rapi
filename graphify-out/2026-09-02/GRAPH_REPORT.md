# Graph Report - api-server  (2026-09-02)

## Corpus Check
- 61 files · ~387,069 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 418 nodes · 586 edges · 27 communities (18 shown, 9 thin omitted)
- Extraction: 96% EXTRACTED · 4% INFERRED · 0% AMBIGUOUS · INFERRED: 25 edges (avg confidence: 0.8)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `c3826064`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Controller
- RapiEntityController
- RapiEntityModel
- Fungsi
- Crud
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

## God Nodes (most connected - your core abstractions)
1. `Controller` - 59 edges
2. `IncidentReportsController` - 26 edges
3. `IncidentsController` - 25 edges
4. `ModelNew` - 24 edges
5. `RapiEntityController` - 23 edges
6. `Fungsi` - 20 edges
7. `Crud` - 19 edges
8. `RapiEntityModel` - 16 edges
9. `IncidentImpact` - 14 edges
10. `Model` - 14 edges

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

## Communities (27 total, 9 thin omitted)

### Community 1 - "RapiEntityController"
Cohesion: 0.05
Nodes (10): ActivityLogsController, CustomMarkersController, CustomMarkerTypesController, EvacuationPointsController, NeedDistributionHistoryController, NeedsController, PhotosController, RapiEntityController (+2 more)

### Community 2 - "RapiEntityModel"
Cohesion: 0.06
Nodes (12): ActivityLog, CustomMarker, CustomMarkerType, EvacuationPoint, Incident, Need, NeedDistributionHistory, Photo (+4 more)

### Community 3 - "Fungsi"
Cohesion: 0.08
Nodes (5): JenisFilterStrategy, StatusFilterStrategy, Fungsi, DateTime, PhpOffice\PhpSpreadsheet\Worksheet\Worksheet

### Community 7 - "BaseDatabaseStrategy"
Cohesion: 0.09
Nodes (6): BaseDatabaseStrategy, ContactFilterStrategy, DeviceFilterStrategy, KaryawanFilterStrategy, PeriodeFilterStrategy, ProdukFilterStrategy

### Community 9 - "IncidentImpact"
Cohesion: 0.11
Nodes (3): IncidentStatusController, IncidentImpact, Throwable

### Community 10 - "DB"
Cohesion: 0.13
Nodes (3): DB, Master, Upload

### Community 11 - "require"
Cohesion: 0.11
Nodes (17): description, homepage, name, require, clancats/hydrahon, eftec/bladeone, firebase/php-jwt, loilo/fuse (+9 more)

### Community 12 - "2026_05_11_rapi_mock_data.sql"
Cohesion: 0.15
Nodes (12): `activity_logs`, `custom_marker_types`, `custom_markers`, `evacuation_points`, `incidents`, `log`, `need_distribution_history`, `needs` (+4 more)

### Community 25 - "RAPI API Response Reference"
Cohesion: 0.33
Nodes (5): Auth, CRUD Format, IndexApi Format, Next.js BFF Member Enrichment, RAPI API Response Reference

## Knowledge Gaps
- **32 isolated node(s):** `name`, `description`, `homepage`, `type`, `tightenco/collect` (+27 more)
  These have ≤1 connection - possible missing edges or undocumented components.
- **9 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `RapiEntityController`, `Fungsi`, `IncidentReportsController`, `IncidentImpact`, `DB`, `IncidentMediaController`, `LogController`?**
  _High betweenness centrality (0.517) - this node is a cross-community bridge._
- **Why does `RapiEntityController` connect `RapiEntityController` to `Controller`, `UsersController`, `IncidentsController`?**
  _High betweenness centrality (0.268) - this node is a cross-community bridge._
- **Why does `ModelNew` connect `ModelNew` to `RapiEntityModel`, `Fungsi`?**
  _High betweenness centrality (0.224) - this node is a cross-community bridge._
- **What connects `name`, `description`, `homepage` to the rest of the system?**
  _32 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Controller` be split into smaller, more focused modules?**
  _Cohesion score 0.07541478129713423 - nodes in this community are weakly interconnected._
- **Should `RapiEntityController` be split into smaller, more focused modules?**
  _Cohesion score 0.049494949494949494 - nodes in this community are weakly interconnected._
- **Should `RapiEntityModel` be split into smaller, more focused modules?**
  _Cohesion score 0.05547652916073969 - nodes in this community are weakly interconnected._