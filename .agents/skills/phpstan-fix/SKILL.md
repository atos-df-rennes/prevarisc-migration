---
name: phpstan-fix
description: Correct PHPStan level 10 findings in the Prevarisc application without changing business behavior
---

# Correcting PHPStan level 10 findings

## Run the analysis

In local CLI sessions and local subagents, run `castor symfony:analyse` from the root of `prevarisc-infra`. Do not substitute direct PHPStan commands if Castor is blocked; report the blocker. For the remote/cloud delegated fallback, see `validate-application`.

## Process

1. Run the analysis and group errors by file.
2. Correct types or control flow without changing business behavior.
3. Avoid suppressions unless there is no sound type-level fix.
4. Re-run the analysis and report any remaining findings.
