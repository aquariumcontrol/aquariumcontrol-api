# Feed API integration tests: feed logs, profile CRUD, remote execution, and
# transactional feed schedule management.

# 1. Reset test database to known baseline
GET {{base_url}}/test_reset_db.php
HTTP 200
[Asserts]
jsonpath "$.status" == "reset_complete"

# 2. Query earliest feed log timestamp and capture its calendar date
# [itest->SW_REQ__api__load_feed_log_start]
GET {{base_url}}/api.php?action=load_feed_log_start
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Captures]
feed_log_date: jsonpath "$.timestamp" regex "^([0-9]{4}-[0-9]{2}-[0-9]{2})"
[Asserts]
jsonpath "$.timestamp" isString

# 3. Query feed log for default trailing 24h period
# [itest->SW_REQ__api__load_feed_log]
GET {{base_url}}/api.php?action=load_feed_log
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$" count == 1
jsonpath "$[0].timestamp" isString
jsonpath "$[0].feederOnTime" toFloat == 5.0
jsonpath "$[0].profileId" toInt == 1
jsonpath "$[0].profileName" == "mock"
jsonpath "$[0].aborted" == false

# 4. Query feed log for specific calendar date
# [itest->SW_REQ__api__load_feed_log]
GET {{base_url}}/api.php?action=load_feed_log&date={{feed_log_date}}
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$" count == 1
jsonpath "$[0].profileName" == "mock"
jsonpath "$[0].aborted" == false

# 5. Load initial feed profiles (verifies snake_case -> camelCase conversion)
# [itest->SW_REQ__api__load_feed_profiles]
# [itest->SW_REQ__api__json_and_naming_conventions]
GET {{base_url}}/api.php?action=load_feed_profiles
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$" count == 1
jsonpath "$[0].profileId" toInt == 1
jsonpath "$[0].profileName" == "mock"
jsonpath "$[0].pause01Duration" toInt == 60
jsonpath "$[0].feed01Duration" toInt == 30
jsonpath "$[0].feed01MainPump1" toInt == 1
jsonpath "$[0].feed01Skimmer" toInt == 0

# 6. Dynamically update feed profile fields (verifies camelCase -> snake_case conversion)
# [itest->SW_REQ__api__update_feed_profile]
# [itest->SW_REQ__api__json_and_naming_conventions]
POST {{base_url}}/api.php?action=update_feed_profile
[BasicAuth]
{{api_user}}: {{api_pass}}
{
  "profileId": 1,
  "profileName": "Test Profile Updated",
  "feed01Duration": 15,
  "feed01Skimmer": 1,
  "feed01MainPump1": 0
}
HTTP 200
[Asserts]
jsonpath "$.status" == "success"

# 7. Verify updated feed profile persisted
# [itest->SW_REQ__api__load_feed_profiles]
GET {{base_url}}/api.php?action=load_feed_profiles
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$" count == 1
jsonpath "$[0].profileName" == "Test Profile Updated"
jsonpath "$[0].feed01Duration" toInt == 15
jsonpath "$[0].feed01Skimmer" toInt == 1
jsonpath "$[0].feed01MainPump1" toInt == 0

# 8. Create a new feed profile
# [itest->SW_REQ__api__create_feed_profile]
POST {{base_url}}/api.php?action=create_feed_profile
[BasicAuth]
{{api_user}}: {{api_pass}}
{
  "profileName": "NewProfile"
}
HTTP 200
[Captures]
new_profile_id: jsonpath "$.id"
[Asserts]
jsonpath "$.status" == "success"
jsonpath "$.id" toInt == 2

# 9. Reject duplicate feed profile name with HTTP 409
# [itest->SW_REQ__api__create_feed_profile]
POST {{base_url}}/api.php?action=create_feed_profile
[BasicAuth]
{{api_user}}: {{api_pass}}
{
  "profileName": "NewProfile"
}
HTTP 409
[Asserts]
jsonpath "$.error" == "Profile already exists"

# 10. Execute existing feed profile remotely
# [itest->SW_REQ__api__execute_feed_profile]
GET {{base_url}}/api.php?action=execute_feed_profile&profileId=1
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$.status" == "executed"
jsonpath "$.output" isString

# 11. Reject non-existent feed profile execution with HTTP 404
# [itest->SW_REQ__api__execute_feed_profile]
GET {{base_url}}/api.php?action=execute_feed_profile&profileId=9999
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 404
[Asserts]
jsonpath "$.error" == "Profile not found"

# 12. Create a feed schedule entry
# [itest->SW_REQ__api__create_feed_schedule_entry]
POST {{base_url}}/api.php?action=create_feed_schedule_entry
[BasicAuth]
{{api_user}}: {{api_pass}}
{
  "profileId": 1,
  "timestamp": "2025-11-23 01:00:00",
  "isWeekly": 0,
  "isDaily": 1
}
HTTP 200
[Asserts]
jsonpath "$.status" == "success"

# 13. Reject duplicate feed schedule timestamp with HTTP 409
# [itest->SW_REQ__api__create_feed_schedule_entry]
POST {{base_url}}/api.php?action=create_feed_schedule_entry
[BasicAuth]
{{api_user}}: {{api_pass}}
{
  "profileId": 1,
  "timestamp": "2025-11-23 01:00:00",
  "isWeekly": 0,
  "isDaily": 1
}
HTTP 409
[Asserts]
jsonpath "$.error" == "Timestamp already exists"

# 14. Load feed schedule entries with joined profile names
# [itest->SW_REQ__api__load_feed_schedule]
GET {{base_url}}/api.php?action=load_feed_schedule
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$" count == 2
jsonpath "$[?(@.timestamp == '2025-11-23 01:00:00')].profileName" == "Test Profile Updated"

# 15. Update feed schedule entry transactionally (DELETE + INSERT)
# [itest->SW_REQ__api__update_feed_schedule_entry]
POST {{base_url}}/api.php?action=update_feed_schedule_entry
[BasicAuth]
{{api_user}}: {{api_pass}}
{
  "timestamp": "2025-11-23 01:00:00",
  "timestampNew": "2025-11-24 02:00:00",
  "profileId": {{new_profile_id}},
  "isWeekly": 1,
  "isDaily": 0
}
HTTP 200
[Asserts]
jsonpath "$.status" == "success"

# 16. Verify updated feed schedule entry
# [itest->SW_REQ__api__load_feed_schedule]
GET {{base_url}}/api.php?action=load_feed_schedule
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$" count == 2
jsonpath "$[?(@.timestamp == '2025-11-24 02:00:00')].profileName" == "NewProfile"
jsonpath "$[?(@.timestamp == '2025-11-24 02:00:00')].isWeekly" toInt == 1

# 17. Delete feed schedule entry by timestamp
# [itest->SW_REQ__api__delete_feed_schedule_entry]
POST {{base_url}}/api.php?action=delete_feed_schedule_entry
[BasicAuth]
{{api_user}}: {{api_pass}}
{
  "timestamp": "2025-11-24 02:00:00"
}
HTTP 200
[Asserts]
jsonpath "$.status" == "deleted"

# 18. Delete feed profile by ID
# [itest->SW_REQ__api__delete_feed_profile]
GET {{base_url}}/api.php?action=delete_feed_profile&profileId={{new_profile_id}}
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$.status" == "deleted"

# 19. Confirm only profile 1 remains
# [itest->SW_REQ__api__load_feed_profiles]
GET {{base_url}}/api.php?action=load_feed_profiles
[BasicAuth]
{{api_user}}: {{api_pass}}
HTTP 200
[Asserts]
jsonpath "$" count == 1
