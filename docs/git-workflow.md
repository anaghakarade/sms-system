# Git Branching & Workflow Policy

This document establishes development Git standards for contributors working on SMSFlow.

---

## 1. Semantic Versioning (SemVer)

SMSFlow adheres strictly to Semantic Versioning:
- **MAJOR version** (e.g. `1.x.x` -> `2.x.x`): breaking changes, architectural overhauls.
- **MINOR version** (e.g. `1.0.x` -> `1.1.x`): new backward-compatible capabilities, refactors.
- **PATCH version** (e.g. `1.1.0` -> `1.1.1`): backward-compatible hotfixes, security patches.

---

## 2. Branching Blueprint

```
                     ┌───────────┐
                     │  release  │ (v1.1.0 Tagged)
                     └─────▲─────┘
                           │
 ┌──────────┐        ┌─────┴─────┐
 │ feature/ │ ────>  │  develop  │ (Shared Integration)
 └──────────┘        └─────▲─────┘
                           │
                     ┌─────┴─────┐
                     │  bugfix/  │
                     └───────────┘
```

- **`main` / `release`**: Contains production-stable code.
- **`develop`**: The main integration branch.
- **`feature/[name]`**: Development of new modules or architectural enhancements. Merged into `develop`.
- **`bugfix/[name]`**: Fixing bugs. Merged into `develop`.
- **`hotfix/[name]`**: Immediate patch for production issues. Merged directly to `main` and `develop`.

---

## 3. Commit Message Standards

Commits must follow the **Conventional Commits** standard format:
```
<type>(<scope>): <description>
```

### Types
- `feat`: A new capability or implementation driver.
- `fix`: A bug fix or syntax correction.
- `docs`: Documentation updates.
- `refactor`: Structural codebase improvements without changing execution rules.
- `test`: Adding missing unit, feature, or integration tests.
- `security`: Security patches or threat-mitigation.
- `perf`: Code optimizations to reduce CPU/memory execution time.

### Examples
- `feat(gateway): implement api gateway request routing pipeline`
- `fix(users): resolve EOF syntax error in adjust balance catch block`
- `docs(rbac): write system roles sequence layouts`
