==============================
aquariumcontrol-api Components
==============================

Software module (``sw_mod`` / ``MOD__``) and component inventory
(``comp`` / ``COMP__``) for ``aquariumcontrol-api``.

.. sw_mod:: AquariumControl PHP REST API
   :id: MOD__api
   :repo: aquariumcontrol-api
   :language: php
   :status: valid
   :safety: none
   :security: YES
   :consists_of: COMP__api__rest_service
   :implements: INT__rest_api
   :uses: INT__mariadb_schema, INT__ramdisk_live_data, INT__posix_mq
   :version: 1

   Apache-hosted PHP REST API service mediating all remote client access
   (Web, Android, iOS) to MariaDB, RAM-disk live telemetry, and POSIX message
   queue actuator commands.

.. comp:: REST API Router & Authentication Service
   :id: COMP__api__rest_service
   :repo: aquariumcontrol-api
   :language: php
   :status: valid
   :safety: none
   :security: YES
   :belongs_to: FEAT__remote_ui
   :implements: INT__rest_api
   :uses: INT__mariadb_schema, INT__ramdisk_live_data, INT__posix_mq
   :version: 1

   Single-entry PHP endpoint (``api.php``, ``db.php``, ``functions.php``)
   enforcing HTTP Basic Auth against bcrypt hashes, CORS preflight handling,
   JSON ``camelCase``/``snake_case`` translation, and CLI command forwarding.
