# Time data API integration test: 24-hour historical telemetry query.

# 1. Reset test database to known baseline
GET {{base_url}}/test_reset_db.php
HTTP 200
[Asserts]
jsonpath "$.status" == "reset_complete"

# 2. Load trailing 24-hour time-series telemetry (all 15 camelCase fields)
# [itest->SW_REQ__api__load_time_data]
GET {{base_url}}/api.php?action=load_time_data
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$" count == 1
jsonpath "$[0].timestamp" isString
jsonpath "$[0].waterTemperature" toFloat == 25.0
jsonpath "$[0].waterTemperatureFiltered" toFloat == 25.5
jsonpath "$[0].phValue" toFloat == 7.0
jsonpath "$[0].phValueFiltered" toFloat == 7.5
jsonpath "$[0].conductivity" toFloat == 50000.0
jsonpath "$[0].conductivityFiltered" toFloat == 65000.0
jsonpath "$[0].refillInProgress" toInt == 1
jsonpath "$[0].tankLevelSwitchPosition" toInt == 1
jsonpath "$[0].tankLevelSwitchInvalid" toInt == 0
jsonpath "$[0].tankLevelSwitchPositionStabilized" toInt == 1
jsonpath "$[0].surfaceVentilationStatus" toInt == 0
jsonpath "$[0].ambientTemperature" toFloat == 22.0
jsonpath "$[0].ambientHumidity" toFloat == 50.0
jsonpath "$[0].heaterStatus" toInt == 1
