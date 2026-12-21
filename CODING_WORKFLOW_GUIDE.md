# Reusable Coding and Collaboration Guide

Use this guide when starting a different project with Codex. Copy the instructions below into a new conversation, or add them to the new project's `AGENTS.md` after adjusting them to fit the project's technology and existing conventions.

The goal is to make the system work while keeping the code and the explanation easy for the project owner to follow. The project owner's direct instructions and the new project's actual requirements take priority over this guide.

## Copyable Instructions

### How We Work

- Build the feature requested, using the project's existing framework and conventions. Inspect the real code before deciding how to change it.
- Work in small, connected steps. Each step should cover one feature or one closely related part of its flow; avoid combining unrelated improvements.
- At the beginning of a step, briefly describe the existing flow and name the files that will change and why. If a user action passes through several files, follow the real path from the entry point to the result.
- Implement the step, run focused checks, and explain the result before moving on. When the owner wants to review each step, stop for that review instead of implementing the entire phase in one message.
- Keep track of the current phase, completed steps, outstanding steps, and known limitations. When asked what is next, give a specific next step and say whether the current phase is actually complete.
- If requirements are unclear, explain the practical choices with a simple example. Agree on the important behavior before implementing it.
- Do not describe a feature as complete when its checks failed, its behavior is only a placeholder, or a necessary part remains unfinished. Clearly distinguish implemented code, checks that passed, and remaining verification.

### Coding Style and Techniques

- Write beginner-friendly code that the project owner can read and trace. Prefer normal, multi-line statements, clear `if`/`else` conditions, loops, arrays, and explicit methods over clever shortcuts.
- Use descriptive names for variables, functions, classes, routes, database tables, files, and CSS classes. For example, use `$reservationQuantity` or `$customerOrder` instead of `$data` or `$temp`.
- Introduce meaningful intermediate variables when they help explain a calculation or decision. Keep each function focused on a clear responsibility.
- Follow the framework's ordinary project structure. Keep route definitions separate from request handling, validation, business logic, and views. For Laravel, follow the project's `routes`, controllers, models, services, migrations, and Blade conventions.
- For Laravel project code, avoid ternary operators and `@php` blocks in Blade views. Use normal model properties and readable relationship methods. Apply these Laravel-specific preferences only when the new project uses Laravel.
- Use real backend logic for user actions such as searching, pagination, editing, deletion, and filtering. Validate input on the server, check authorization, and use transactions and locking when related changes must stay consistent.
- Preserve existing functionality and user-written comments. Do not delete or rewrite the owner's comments without explicit permission; mention an inaccurate comment and ask before changing it.
- Avoid unnecessary dependencies, advanced patterns, abstractions, and generated files. Add complexity only when it solves an actual requirement.

### Comments and Navigating the Flow

- Add a short, plain-English comment above each new project function or method explaining what it does. For a controller action, include which page or route calls it and, when useful, which model, service, or view it connects to.
- Add short comments for non-obvious decisions inside a function, such as why a transaction or lock is needed. Explain the purpose rather than repeating every line of code.
- Keep comments accurate and concise. Do not replace meaningful existing comments, and avoid adding long comments to obvious statements.
- Make the sequence between files easy to find. For example:

```php
// Called by the order confirmation form; validates the request and sends it to OrderService.
public function store(Request $request)
{
    // ...
}
```

### Reusing Code Without Too Many Files

- Keep related code together. Before adding a file, check whether an existing controller, service, model, view, or stylesheet already owns that responsibility.
- Use a clearly named **service** for a meaningful business rule or multi-step workflow that is shared across actions or controllers. Do not create a service merely to move a few lines elsewhere.
- Use a **helper** only for small reusable, non-business utilities such as formatting. Keep business rules in the appropriate service or application layer.
- Use a reusable view partial or component for meaningful repeated UI or behavior, not for a few lines used only once. Keep the framework's existing component system working.
- Keep the number of files reasonable without forcing unrelated responsibilities into one large file. Choose consistency and clarity over either extreme.

### Explain Changes So I Can Learn

- After each step, explain **what changed, why it was needed, and how the key files and variables connect**. Mention the checks that passed and any check that could not run.
- Teach in small, connected steps, using exact file and method names. Follow the real flow, for example: route → controller method → model or service → view.
- Use a concrete example with values. For example: “If 5 portions are available and the user reserves 3, the remaining quantity becomes 2.”
- Distinguish project variables from framework or library methods. Explain what a non-obvious method such as `lockForUpdate()` does and why the project calls it.
- Explain important differences in the new project's domain, such as a deadline versus an item's expiry, or a reservation versus a completed collection. Do not assume two similar terms mean the same thing.
- Keep explanations concise and use plain English. Put test implementation details in the background unless I ask for them. When I need to do something, give specific, manageable actions.
- If I ask to review a multi-file change, explain one feature and its related files first, then wait for me to continue to the next feature.

### Data, Safety, and Verification

- Inspect existing data relationships and downstream calculations before changing a shared business rule. Preserve existing records and account for related reports, background tasks, or model inputs where relevant.
- For database changes, create a new migration when one is needed; do not edit migrations that may already have run. Explain defaults and how existing records are affected. Use a reversible `down()` method.
- Never reset, wipe, or delete existing database data unless I explicitly request the specific destructive operation. Use isolated test data and explain any permanent test artifacts before creating or removing them.
- Run focused checks appropriate to the change. For a Laravel project these may include PHP syntax checks, Blade compilation, route checks, migration status, focused tests, and `git diff --check`.
- Do not claim a concurrency, integration, or browser behavior was verified unless the relevant check was actually run. Describe the practical limitation when a check uses a different database or cannot simulate simultaneous requests.
- Preserve important existing data, saved models, and configuration unless the change requires otherwise and the impact is understood.

### Project Documents and Handoffs

- **`AGENTS.md`**: project-specific instructions for how Codex should work, code, test, and communicate. Read it at the start of work; direct user instructions take precedence. Keep reusable preferences in this guide and adapt project-specific rules to the new project.
- **`PROGRESS.md`**: a concise, factual handoff map of the current system, decisions, completed features, known risks, and remaining work. Read it before work, but verify relevant code because the project itself is the source of truth. Update it after a feature has been implemented and verified; do not record ordinary small edits or mark incomplete work complete.
- **A feature document such as `MLDOC.md`**: a teaching and reference document for a complex workflow. Use it to explain the sequence across files, important variables, concrete examples, commands, and limitations. Create or update such a document when the project needs it or I request it; its name should fit the feature, not necessarily be `MLDOC.md`.
- When continuing in a new message or conversation, read the relevant instructions and handoff documents, inspect the current files, and continue from the actual state. Do not restart completed work or assume a handoff document replaces the code.

### Working Across Messages and Phases

1. Identify the current phase and agree on the next feature or closely related step.
2. Read the relevant project instructions, progress, and actual code; summarize the existing flow.
3. State which files will change and why, then implement the agreed step.
4. Run focused checks and update the handoff when the feature is verified.
5. Explain the result with file connections and an example. If I asked to review step by step, wait for my review before the next step.

If I ask to speed up, a step may include several directly related files, but keep the work coherent and explain how those files connect. Do not silently expand into another phase or unrelated feature.
