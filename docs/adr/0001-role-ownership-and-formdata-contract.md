# ADR 0001: Role Ownership Scoping, Public Routes, and FormData Normalization

Date: 2026-12-09
Status: Accepted

## Context

An end-to-end audit of `front-end-rapi` and `api-server-rapi` revealed inconsistent role gates between the Dashboard map, management pages, and backend controllers, as well as data corruption when `BaseApi.ts` converts `POST` JSON payloads into `FormData` (turning nested booleans like `false` into truthy `"false"` strings).

## Decisions

1. **Posko (Shelters) & Titik Evakuasi (Evacuation Points)**:
   - `admin` has full create, edit, and delete access everywhere.
   - `member` can create new records and edit records they created or are tagged/assigned to, across both management pages and the Dashboard map.
   - Delete (soft-delete to Sampah marker and permanent delete) remains `admin`-only.

2. **Custom Markers & Custom Marker Types**:
   - `CustomMarkerTypes` (template warna, ikon, bentuk, atribut) is `admin`-only for writes (`POST`/`PUT`/`DELETE`); `GET` remains readable for map rendering.
   - `CustomMarkers` allows `member` to create and edit their own markers (with ownership scoping enforced in the backend and reflected in `/custom-marker` tab Marker); delete remains `admin`-only.

3. **Tagged Members on Incidents**:
   - Members listed in `incident.taggedMemberIds` may edit the parent incident and its child operational records (`victims`, `needs`, `photos`, `status`, `media`), with consistent ID alias normalization (`MBR-001` ↔ `1`).
   - Delete remains `admin`-only; unauthorized mutation attempts return HTTP 403 (not 500).

4. **FormData Transport & Type Normalization**:
   - Keep `FormData` transport for `POST` requests to preserve shared-hosting (Hostinger) WAF compatibility.
   - Normalize nested boolean/numeric values in `RapiEntityModel` (`jsonFields`) on the backend and defensively normalize on frontend API mappers.
