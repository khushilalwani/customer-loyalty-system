# Manual test plan

| Area | Test | Expected result |
|---|---|---|
| Customer authentication | Sign in with an email absent from `users` | Rejected; dashboard does not open |
| Customer authentication | Register a new customer | User row is inserted with a password hash |
| Customer authentication | Sign in with registered email and correct password | Customer dashboard opens |
| Customer authentication | Sign in with incorrect password | Rejected |
| Session protection | Open customer dashboard without login | Redirected to customer sign-in |
| Admin authentication | Open admin page without admin session | Redirected to admin login |
| Rewards | Add a reward in admin portal | Reward is stored in `rewards` |
| Rewards | Edit reward points/stock/status | Database row is updated |
| Product codes | Redeem a valid code | Points ledger is credited once |
| Product codes | Redeem the same code again | Duplicate redemption is rejected |
| Redemptions | Redeem a reward with insufficient points | Request is rejected |

Record actual test date, environment, result and screenshots before submission.
