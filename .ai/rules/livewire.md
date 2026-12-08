---
paths:
  - 'app/Livewire/**'
---

# Livewire

## Organize business logic by bounded domain under app/Domain
Place all models, actions, queries, DTOs, enums, events, listeners, policies, and domain support classes inside app/Domain/<Context>/ rather than app/Models or top-level folders. Keep app/Http and app/Livewire strictly as thin delivery layers that validate, authorize, invoke an Action or Query, and return a response; never import Http or Livewire inside app/Domain or use DB:: in controllers.
