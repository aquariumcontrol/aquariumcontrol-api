========================
REST API Hurl Test Suite
========================

End-to-end HTTP integration tests for :need:`COMP__api__rest_service` live
under ``aquariumcontrol-api/tests/`` as nine plain-text
`Hurl <https://hurl.dev>`_ files (with shared default variables in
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

Each ``.hurl`` file is annotated with ``# [itest->SW_REQ__api__*]`` comments
and automatically extracted by ``scripts/sync_components.py`` into
:doc:`generated_traces` as ``TC__api_itest__*`` (``framework: hurl``,
``test_level: integration``).

Starting the Local Docker & MariaDB Environment
===============================================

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
=========================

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
   file begins by invoking ``test_reset_db.php`` to truncate and re-seed the
   shared test database to a deterministic baseline, so parallel execution will
   interfere between test files.

Auto-Extracted Integration Test Cases
=====================================

.. needtable::
   :filter: type == 'test_case' and repo == 'aquariumcontrol-api'
   :columns: id; title; file; result; fully_verifies
   :style: table
