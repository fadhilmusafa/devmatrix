# Technology Profile

Generated from DevMatrix technology options.

| Area | Selection |
| --- | --- |
| Backend | laravel13 |
| Frontend preset | none |
| UI preset | tailwind_daisyui |
| Auth | sanctum_token |
| Docs | openapi_yaml |
| API style | rest_openapi |
| Data layer | mysql |
| Deployment | local_zip |
| AI preset | local_rules |
| Admin starter | included as implementation notes |
| API tests | included |
| UI builder | handoff notes included |
| Observability | checklist included |
| Queue | not required for MVP |
| Tenancy | single tenant |

## Integration notes
- Keep Laravel as the source of truth for API contracts, validation, auth, and RBAC.
- Use the frontend preset as a companion app or Blade starter, depending on the selected option.
- Review generated migrations and relationship behavior before production deployment.