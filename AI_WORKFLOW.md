# AI_WORKFLOW

## AI tools used

- **OpenAI Codex (GPT-5.2-Codex)** in CLI and in PhpStorm for most implementation and refactoring work.
- **ChatGPT** for environment setup help, `AGENTS.md` interpretation, and troubleshooting support.

## Work breakdown (plan and iterations)

1. **Setup + guardrails**
   - Confirmed repository conventions and operating flow for Codex.
   - Reviewed `AGENTS.md` to align with project constraints.
2. **Plan mode first (extensively used)**
   - Used Codex plan mode to break larger tasks into concrete implementation steps before coding.
   - Example planning prompt used:
     - _"Let's plan implementation for: Task C (Admin CLI): CSV Import for Events ... upsert behavior ... row-level errors ... summary (imported/updated/skipped/failed)."_
3. **Implementation iterations**
   - Executed coding in Codex (CLI + PhpStorm integration) with iterative edit/check loops.
   - Kept manual edits for targeted improvements where faster or clearer.
4. **Finalization planning pass**
   - Used plan mode again to identify project-completion gaps.
   - Example finalization prompt used:
     - _"Let's check the repository docs and plan what else is missing to finalize the project ... phpcsfixer configured with PER ... docs updates for controllers/CLI imports ... sample CSV files and/or fixtures."_

## Correctness verification

- Ran available local checks/tests throughout implementation.
- Performed manual testing for CLI/API behavior and troubleshooting.
- Re-tested after fixes to confirm behavior and avoid regressions.

## What AI did vs what I decided

### AI responsibilities

- Produced draft implementations and incremental code edits.
- Generated planning breakdowns and troubleshooting suggestions.
- Proposed documentation/checklist updates for finalization.

### Human responsibilities

- Chose final approach when multiple implementation options existed.
- Decided scope cutoffs and prioritization of follow-up items.
- Validated outcomes with manual testing and accepted final behavior.

## Key tradeoffs and decisions (and why)

- **Codex-first development** for speed and tight iteration loops in the codebase.
- **ChatGPT as secondary support** to unblock setup/troubleshooting without splitting primary implementation context.
- **Plan mode before major changes** to reduce rework and improve sequencing.
- **Pragmatic validation mix** (automated checks + manual tests) for balanced confidence and delivery speed.
- **Selective documentation follow-ups** (e.g., PER/phpcsfixer notes, controller/CLI docs, sample CSV guidance) prioritized where they improved project handoff clarity.
