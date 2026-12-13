# Filter / Number integration checkpoint

## Current checkpoint (2026-12-13)

The shared contracts and Filter unification branches test [Number 3b8e2d4](https://github.com/componenta/number/commit/3b8e2d40439e9997132cd344b2a73285f0f9e0a9).
The existing setup script exposes that exact checkout as version 1.2.0 in the disposable Composer manifest and verifies the installed source.
The same revision runs in the test, Iterator, compatibility, benchmark and mutation workflows.

## Previous checkpoint (2026-12-12)

The shared Number CI-only pin is now [`e8cabb2`](https://github.com/componenta/number/commit/e8cabb25e90e12cc2e3e7c518b0bf689bfe97873), replacing `dd4d4d7842329638f9c18e61707c84e737751858`. The isolated [consumer acceptance](https://github.com/componenta/number/actions/runs/49025830232) passed all seven jobs with the unchanged Filter revision [`eb1b563`](https://github.com/componenta/filter/commit/eb1b563ce7d9c8a633b17bd49029e51fcc934d5c). PHP 8.4 passed 603 tests / 12,363 assertions with three existing skips; PHP 8.5 passed 606 tests / 12,376 assertions. Both passed normal, randomized and reverse execution. The Number-only differential passed 8,314 observations in each of three precision/function-availability configurations on both PHP versions (49,884 total), without differences. All 300 independently checked decimal fixtures passed on each version, and divisibility fixture regeneration was unchanged. These observations establish compatibility for the tested source graph, not global Number mutation acceptance.

The same Number pin is refreshed in Byte's unification branch. The shared Filter install/verification script is the only dependency-pin change; all existing workflows, stable Composer constraints, production sources and assertions are preserved. Filter's own mutation, Iterator integration, benchmark and full differential workflows still require fresh results for this revision. The global Number mutation gate remains open; no main merge or release authorization.

## Historical checkpoint

- Filter production and test baseline: `0da4f467afe19da1cf8c69487c88fa6a75a93e5d`.
- Previous Number integration pin: `59da0593749ebfcc1810b5098a21346a498d8479`.
- New Number integration pin: [`f755511b56f0fe4543e8f7a76fd88e328feffaf1`](https://github.com/componenta/number/commit/f755511b56f0fe4543e8f7a76fd88e328feffaf1), 44 commits ahead of the previous pin and identical to the Byte integration pin.
- The Byte revision [`edbf9ee`](https://github.com/componenta/byte/commit/edbf9eebdc58d31ee58e8a7e921af8ae3a338c3f) passed [CI](https://github.com/componenta/byte/actions/runs/48844596952) (130 Byte tests and 783 Number tests), [251,426 exact rational checks](https://github.com/componenta/byte/actions/runs/48844596930) with zero mismatches, and [paired benchmarks](https://github.com/componenta/byte/actions/runs/48844596956). Its current-baseline OPcache-on comparison showed canonical SI parsing improved 8.0% / 5.7%, KB alias parsing 14.0% / 14.3%, IEC parsing 9.3% / 10.0%, and whole-byte IEC parsing 5.6% / 6.5% on PHP 8.4 / 8.5, respectively. Small metadata-access overhead remains. The legacy-baseline SI parser overhead is not fully eliminated.

This checkpoint refreshes the CI-only dependency pin, not the public Filter API, stable Composer constraint, release metadata or production code. All five existing integration, test, mutation and benchmark workflows must verify the installed Number source against the exact checked-out revision after dependency resolution. Differential and benchmark baselines are verified too when they use the candidate. Existing tests, independent fixtures and all thresholds are unchanged.

Acceptance pending: normal/random/reverse-order Pest, differential compatibility, mutation audit, Iterator integration and benchmark results for the refreshed pin. The original Number mutation workflow still had one unfinished shard at the time of this change; no merge or release authorization is implied.
