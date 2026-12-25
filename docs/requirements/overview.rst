========================
Live Overview Telemetry
========================

Requirements for live RAM-disk signal retrieval in
:need:`COMP__api__rest_service`.

.. sw_req:: Serve Live Overview Signals from RAM-Disk Files
   :id: SW_REQ__api__load_overview_signals
   :reqtype: Functional
   :safety: none
   :security: NO
   :status: valid
   :repo: aquariumcontrol-api
   :satisfied_by: COMP__api__rest_service
   :derived_from: SYS_REQ__api__expose_telemetry_and_config
   :verification_method: integration_test
   :tags: needs_impl, needs_itest
   :version: 1

   When invoked with ``action=load_overview_signals``, ``api.php`` shall read
   all twelve live telemetry and actuator status files from
   ``/var/local/aquarium-ctrl/`` via ``getSignalValue()`` (falling back to a
   deterministic CRC32-derived mock value only when a file does not exist in
   standalone test environments) and return the ``camelCase`` JSON object with
   the following fields and types:

   .. list-table::
      :header-rows: 1
      :widths: 34 36 15 15

      * - JSON Field
        - RAM-Disk File (``/var/local/aquarium-ctrl/``)
        - Type
        - Example
      * - ``timestamp``
        - ``aquarium-ctrl-ts``
        - ``string``
        - ``2025-11-18 19:21:15``
      * - ``waterTemperature``
        - ``atlsscntfc-temp``
        - ``float``
        - ``25.4``
      * - ``filteredWaterTemperature``
        - ``atlsscntfc-tempfltrd``
        - ``float``
        - ``25.3``
      * - ``phValue``
        - ``atlsscntfc-ph``
        - ``float``
        - ``8.12``
      * - ``filteredPhValue``
        - ``atlsscntfc-phfltrd``
        - ``float``
        - ``8.10``
      * - ``conductivity``
        - ``atlsscntfc-conduc``
        - ``float``
        - ``53100.0``
      * - ``filteredConductivity``
        - ``atlsscntfc-conducfltrd``
        - ``float``
        - ``53050.0``
      * - ``tankLevelSwitchPosition``
        - ``tnklvlswtch``
        - ``string``
        - ``HIGH`` / ``LOW``
      * - ``surfaceVentilationStatus``
        - ``srfcvntltn``
        - ``string``
        - ``ON`` / ``OFF``
      * - ``ambientTemperature``
        - ``ambtemp``
        - ``float``
        - ``22.1``
      * - ``ambientHumidity``
        - ``ambhum``
        - ``float``
        - ``54.2``
      * - ``heatingStatus``
        - ``htng``
        - ``string``
        - ``ON`` / ``OFF``
