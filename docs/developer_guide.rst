==========================
REST API Developer Guide
==========================

Developer and deployment reference for the AquariumControl PHP REST API
(``aquariumcontrol-api``).

For the formal protocol contract, atomic software requirements, auto-extracted
traces, and Docker/Hurl verification instructions, see:

* **Architecture Interface Contract:** :need:`INT__rest_api`
* **Software Module & Component:** :need:`MOD__api` / :need:`COMP__api__rest_service`
* **Atomic Software Requirements:** :doc:`requirements/index`
* **Auto-Extracted PHP & Hurl Traces:** :doc:`generated_traces`
* **Local Docker & Hurl Test Suite:** :doc:`verification`

Purpose
=======

The REST API serves as a single authenticated HTTP/JSON gateway deployed under
Apache (``/api.php``) for all remote clients (dynamic web interface, Android
app, and iOS app). It isolates external clients from direct MariaDB access,
RAM-disk live telemetry files, and local ``aquarium_client`` IPC calls.

Naming & Coding Conventions
===========================

To keep the SQL schema, PHP router, URL parameters, and JSON payloads
consistent across platforms (PHP, JavaScript, Kotlin, Swift), the repository
follows four casing conventions:

.. list-table::
   :header-rows: 1
   :widths: 30 22 48

   * - Context
     - Convention
     - Examples
   * - API ``action`` names & MariaDB columns
     - ``snake_case``
     - ``load_overview_signals``, ``dosing_volume``, ``feed_profiles``
   * - URL query parameters & JSON keys
     - ``camelCase``
     - ``profileId``, ``dosingVolume``, ``filteredWaterTemperature``
   * - PHP variables & functions
     - ``camelCase``
     - ``$storedHash``, ``sendJson()``, ``convertKeysToSnakeCase()``
   * - Files & RAM-disk signal names
     - ``kebab-case`` / ``snake_case``
     - ``aquarium-ctrl-ts``, ``test_reset_db.php``

``sendJson()`` in ``functions.php`` automatically converts outgoing database
rows from ``snake_case`` to ``camelCase``. Incoming JSON payloads for dynamic
updates (such as ``update_feed_profile``) are translated back with
``convertKeysToSnakeCase()``, which preserves ``pump1`` and ``pump2`` without
inserting an underscore before the trailing digit.

Timestamps across requests and responses use ``YYYY-MM-DD hh:mm:ss`` (for
example ``2025-11-18 19:21:15``).

Repository File Layout & Deployment
===================================

Production Files
----------------

Deploy only the three runtime PHP files to the Apache document root
(``/var/www/html/``, as described in :doc:`/operations/debian_linux` and
packaged by :doc:`/operations/debian_package`):

* **api.php** — Entry point handling CORS headers and ``OPTIONS`` preflight,
  HTTP Basic Auth with ``password_verify()`` against MariaDB ``users``, and
  the ``switch ($action)`` router for all endpoints.
* **db.php** — MariaDB connection setup via ``mysqli`` using environment
  variables or configured database credentials.
* **functions.php** — Shared helpers: ``convertKeysToCamelCase()``,
  ``convertKeysToSnakeCase()``, ``sendJson()``, ``getSignalValue()`` (with
  deterministic CRC32 mock fallback when ``/var/local/aquarium-ctrl/*`` files
  are absent), ``executeCommand()`` (with simulation fallback when
  ``/usr/local/bin/aquarium_client`` is absent), and ``requireParams()``.

Development & Test-Only Files
-----------------------------

.. warning::

   **Do NOT deploy the test helper scripts below to the production Raspberry Pi!**
   They truncate tables, insert synthetic records, or expose diagnostics
   without the normal production safeguards.

* **test_reset_db.php** — Truncates and repopulates test database tables to a
  deterministic baseline at the start of each Hurl integration test file.
* **test_generate_mock_data.php** — Populates synthetic time-series and log
  rows for local development and UI testing.
* **test.php** — Minimal connectivity/diagnostic helper for container setup.
* **Dockerfile** — Local PHP/Apache container definition for standalone API
  testing alongside a test MariaDB instance (see :doc:`verification`).

Tagging PHP Implementation & Hurl Test Traces
=============================================

Production PHP endpoints and helpers in ``aquariumcontrol-api`` are annotated
with implementation comments, and Hurl test files carry integration test
comments:

.. code-block:: php

   // [impl->SW_REQ__api__load_overview_signals]
   case 'load_overview_signals':
       ...

.. code-block:: text

   # [itest->SW_REQ__api__load_overview_signals]
   GET {{base_url}}/api.php?action=load_overview_signals

During ``make html`` / ``make strict`` in ``aquariumcontrol-doc``,
``scripts/sync_components.py`` automatically scans ``*.php`` (skipping
``test*.php``) and ``tests/*.hurl`` and generates :doc:`generated_traces`.
