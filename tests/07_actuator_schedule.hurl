# Actuator schedule API integration tests: reading and transactional update of
# all four actuator operation windows.

# 1. Reset test database to known baseline
GET {{base_url}}/test_reset_db.php
HTTP 200
[Asserts]
jsonpath "$.status" == "reset_complete"

# 2. Load initial actuator schedule windows
# [itest->SW_REQ__api__load_actuator_schedule]
GET {{base_url}}/api.php?action=load_actuator_schedule
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$" count == 4
jsonpath "$[?(@.scheduleType == 'balling')].startTime" startsWith "08:00"
jsonpath "$[?(@.scheduleType == 'balling')].stopTime" startsWith "20:00"
jsonpath "$[?(@.scheduleType == 'balling')].isActive" toInt == 1
jsonpath "$[?(@.scheduleType == 'refill')].startTime" startsWith "09:00"
jsonpath "$[?(@.scheduleType == 'refill')].stopTime" startsWith "19:00"
jsonpath "$[?(@.scheduleType == 'refill')].isActive" toInt == 0
jsonpath "$[?(@.scheduleType == 'ventilation')].startTime" startsWith "10:00"
jsonpath "$[?(@.scheduleType == 'ventilation')].stopTime" startsWith "18:00"
jsonpath "$[?(@.scheduleType == 'ventilation')].isActive" toInt == 1
jsonpath "$[?(@.scheduleType == 'heating')].startTime" startsWith "11:15"
jsonpath "$[?(@.scheduleType == 'heating')].stopTime" startsWith "17:44"
jsonpath "$[?(@.scheduleType == 'heating')].isActive" toInt == 0

# 3. Reject incomplete schedule payload with HTTP 400
# [itest->SW_REQ__api__update_actuator_schedule]
POST {{base_url}}/api.php?action=update_actuator_schedule
[BasicAuth]
{{api_user}}: {{api_pass}}
{
  "ballingRangeStartTime": "01:11"
}
HTTP 400
[Asserts]
jsonpath "$.error" contains "Missing parameter"

# 4. Update all four actuator schedule windows transactionally
# [itest->SW_REQ__api__update_actuator_schedule]
POST {{base_url}}/api.php?action=update_actuator_schedule
[BasicAuth]
{{api_user}}: {{api_pass}}
{
  "ballingRangeStartTime": "01:11",
  "ballingRangeFinishTime": "23:23",
  "ballingRangeIsActive": 0,
  "refillRangeStartTime": "02:22",
  "refillRangeFinishTime": "22:22",
  "refillRangeIsActive": 1,
  "ventilationRangeStartTime": "03:33",
  "ventilationRangeFinishTime": "21:21",
  "ventilationRangeIsActive": 0,
  "heatingRangeStartTime": "04:44",
  "heatingRangeFinishTime": "20:20",
  "heatingRangeIsActive": 1
}
HTTP 200
[Asserts]
jsonpath "$.status" == "success"

# 5. Verify all four updated windows persisted
# [itest->SW_REQ__api__load_actuator_schedule]
GET {{base_url}}/api.php?action=load_actuator_schedule
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$" count == 4
jsonpath "$[?(@.scheduleType == 'balling')].startTime" startsWith "01:11"
jsonpath "$[?(@.scheduleType == 'balling')].stopTime" startsWith "23:23"
jsonpath "$[?(@.scheduleType == 'balling')].isActive" toInt == 0
jsonpath "$[?(@.scheduleType == 'refill')].startTime" startsWith "02:22"
jsonpath "$[?(@.scheduleType == 'refill')].stopTime" startsWith "22:22"
jsonpath "$[?(@.scheduleType == 'refill')].isActive" toInt == 1
jsonpath "$[?(@.scheduleType == 'ventilation')].startTime" startsWith "03:33"
jsonpath "$[?(@.scheduleType == 'ventilation')].stopTime" startsWith "21:21"
jsonpath "$[?(@.scheduleType == 'ventilation')].isActive" toInt == 0
jsonpath "$[?(@.scheduleType == 'heating')].startTime" startsWith "04:44"
jsonpath "$[?(@.scheduleType == 'heating')].stopTime" startsWith "20:20"
jsonpath "$[?(@.scheduleType == 'heating')].isActive" toInt == 1
