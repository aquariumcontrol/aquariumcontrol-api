=============================
REST API Verification & Tests
=============================

Component Test Plan for :need:`MOD__api` / :need:`COMP__api__rest_service`
(``aquariumcontrol-api``). For the system-wide verification strategy, see
:doc:`/system/test_plan`.

Scope & Test Levels
===================

All 34 PHP REST API software requirements (:doc:`requirements/index`) are
verified through **automated black-box HTTP integration tests** implemented as
nine plain-text `Hurl <https://hurl.dev>`_ files under
``aquariumcontrol-api/tests/`` (56 total HTTP requests, shared defaults in
``tests/vars.env``):

#. **01_general.hurl** — CORS preflight, Basic Auth 401/200, ``check_auth``, ``test_hash``, invalid action 400
#. **02_overview.hurl** — ``load_overview_signals`` (all 12 fields & types)
#. **03_balling.hurl** — log start, trailing period & date filtering, setpoint read/update, 405/400 checks
#. **04_feed.hurl** — logs, profile CRUD + 409 duplicate check, remote execution + 404, schedule CRUD + transactional update
#. **05_heating.hurl** — temperature setpoints read/update, 405 check, daily energy statistics
#. **06_refill.hurl** — logs, live RAM-disk state, ``set_refill_state`` allowlist & 400 check
#. **07_actuator_schedule.hurl** — reading and transactional updates of all 4 windows + 400 check
#. **08_time_data.hurl** — 24-hour historical telemetry (all 15 fields)
#. **09_ventilation.hurl** — temperature setpoints read/update + 405 check

Test Methodologies & Tools
==========================

* **Deterministic State Isolation:** Each ``.hurl`` file begins by calling
  ``test_reset_db.php`` to truncate and re-seed the shared MariaDB test
  database to a known baseline before executing assertions.
* **Black-Box HTTP & JSONPath Verification:** `Hurl <https://hurl.dev>`_
  validates HTTP status codes, CORS headers, Basic Auth enforcement, method
  restrictions (``405``), parameter validation (``400`` / ``404`` / ``409``),
  and JSONPath response schemas/types.
* **Containerized Runtime:** Local Apache + PHP 8.2 execution via
  ``aquariumcontrol-api/Dockerfile`` connected to local MariaDB
  (``host.docker.internal``).
* **Traceability & JUnit Export:** ``.hurl`` files carry
  ``# [itest->SW_REQ__api__*]`` annotations extracted by
  ``scripts/sync_components.py`` into :doc:`generated_traces` as
  ``TC__api_itest__*`` (``framework: hurl``), with optional JUnit XML export
  for live pass/fail reporting.

Test Environment & Execution
============================

Starting the Local Docker & MariaDB Environment
-----------------------------------------------

``db.php`` automatically detects Docker (``/.dockerenv``) and connects to
MariaDB on ``host.docker.internal`` (database and user ``aquarium``). Before
running the Hurl suite locally on macOS:

#. Ensure the local MariaDB service is running (with the schema imported from
   ``aquariumcontrol-database``):

   .. code-block:: bash

      brew services start mariadb

#. Build and start the PHP/Apache container from ``aquariumcontrol-api``
   (mounts the repository live into ``/var/www/html`` on port ``8080``):

   .. code-block:: bash

      cd aquariumcontrol-api
      docker build -t aquarium-api .
      docker run --rm -d --name aquarium-api -p 8080:80 -v "$PWD":/var/www/html aquarium-api

#. When finished testing, stop and remove the temporary container:

   .. code-block:: bash

      docker stop aquarium-api

Running the Suite Locally
-------------------------

Run all nine suites sequentially against ``http://localhost:8080``:

.. code-block:: bash

   cd aquariumcontrol-api
   hurl --test --jobs 1 --variables-file tests/vars.env tests/*.hurl

To target a different host or port without editing ``tests/vars.env``, pass
``--variable base_url=http://<host>:<port>``.

To export a JUnit XML report for live pass/fail ingestion by
``aquariumcontrol-doc``:

.. code-block:: bash

   hurl --test --jobs 1 --variables-file tests/vars.env --report-junit junit.xml tests/*.hurl
   cd ../aquariumcontrol-doc
   make strict API_JUNIT_XML=../aquariumcontrol-api/junit.xml

.. important::

   Always run Hurl with ``--jobs 1`` (sequential execution). Each ``.hurl``
   file invokes ``test_reset_db.php`` against the shared test database, so
   parallel execution interferes between test files.

Quality Gates & Known Limitations
=================================

* **API change gate:** All 9 Hurl suites (56 requests) must pass with
  ``--jobs 1``, and both static client contract checks
  (``make check-website-api`` and ``make check-android-api`` in
  ``aquariumcontrol-doc``) must pass before deploying changes to ``api.php``.
* **Known limitations:**

  * Tests run against the Docker/Apache container where
    ``/var/local/aquarium-ctrl/*`` and ``/usr/local/bin/aquarium_client`` are
    absent, exercising the deterministic CRC32/simulation fallbacks in
    ``functions.php`` rather than live POSIX MQ IPC.
  * The Hurl suite runs locally rather than in GitHub Actions CI (no hosted
    MariaDB + Docker API workflow yet).

Traceable Test Cases
====================

.. needtable::
   :filter: type == 'test_case' and repo == 'aquariumcontrol-api'
   :columns: id; title; file; result; fully_verifies
   :style: table
