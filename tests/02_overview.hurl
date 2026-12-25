# Overview API integration test: live RAM-disk signal snapshot (or deterministic
# CRC32 mock fallback when /var/local/aquarium-ctrl/* files are absent).

# 1. Reset test database to known baseline
GET {{base_url}}/test_reset_db.php
HTTP 200
[Asserts]
jsonpath "$.status" == "reset_complete"

# 2. Load all twelve overview signals in camelCase JSON
# [itest->SW_REQ__api__load_overview_signals]
GET {{base_url}}/api.php?action=load_overview_signals
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
header "Content-Type" contains "application/json"
jsonpath "$.timestamp" isString
jsonpath "$.waterTemperature" isNumber
jsonpath "$.filteredWaterTemperature" isNumber
jsonpath "$.phValue" isNumber
jsonpath "$.filteredPhValue" isNumber
jsonpath "$.conductivity" isNumber
jsonpath "$.filteredConductivity" isNumber
jsonpath "$.tankLevelSwitchPosition" isString
jsonpath "$.surfaceVentilationStatus" isString
jsonpath "$.ambientTemperature" isNumber
jsonpath "$.ambientHumidity" isNumber
jsonpath "$.heatingStatus" isString
