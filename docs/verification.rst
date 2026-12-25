=========================
REST API Hurl Test Suite
=========================

End-to-end HTTP integration tests for :need:`COMP__api__rest_service` are
implemented as plain-text `Hurl <https://hurl.dev>`_ test files under
``aquariumcontrol-api/tests/`` (``01_general.hurl`` through
``09_ventilation.hurl``).

Each ``.hurl`` file is annotated with ``# [itest->SW_REQ__api__*]`` comments
and automatically extracted by ``scripts/sync_components.py`` into
:doc:`generated_traces` as ``TC__api_itest__*`` (``framework: hurl``,
``test_level: integration``).

Running the Suite Locally
=========================

Against a local Docker/Apache + MariaDB instance serving ``api.php`` on
``http://localhost:8080``:

.. code-block:: bash

   cd aquariumcontrol-api
   hurl --test --jobs 1 --variables-file tests/vars.env tests/*.hurl

To export a JUnit XML report for live pass/fail ingestion by
``aquariumcontrol-doc``:

.. code-block:: bash

   hurl --test --jobs 1 --variables-file tests/vars.env --report-junit junit.xml tests/*.hurl

.. important::

   Always run with ``--jobs 1`` (sequential execution). Each ``.hurl`` test
   begins by calling ``test_reset_db.php`` to truncate and re-seed the shared
   test database to a deterministic baseline.

Auto-Extracted Integration Test Cases
=====================================

.. needtable::
   :filter: type == 'test_case' and repo == 'aquariumcontrol-api'
   :columns: id; title; file; result; fully_verifies
   :style: table
