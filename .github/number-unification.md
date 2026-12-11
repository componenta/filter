# Filter / Number integration checkpoint

- Filter production and test baseline: `0da4f467afe19da1cf8c69487c88fa6a75a93e5d`.
- Previous Number integration pin: `59da0593749ebfcc1810b5098a21346a498d8479`.
- New Number integration pin: [`f755511b56f0fe4543e8f7a76fd88e328feffaf1`](https://github.com/componenta/number/commit/f755511b56f0fe4543e8f7a76fd88e328feffaf1), 44 commits ahead of the previous pin and identical to the Byte integration pin.
- The Byte revision [`edbf9ee`](https://github.com/componenta/byte/commit/edbf9eebdc58d31ee58e8a7e921af8ae3a338c3f) passed [CI](https://github.com/componenta/byte/actions/runs/48844596952) (130 Byte tests and 783 Number tests), [251,426 exact rational checks](https://github.com/componenta/byte/actions/runs/48844596930) with zero mismatches, and [paired benchmarks](https://github.com/componenta/byte/actions/runs/48844596956). Its current-baseline OPcache-on comparison showed canonical SI parsing improved 8.0% / 5.7%, KB alias parsing 14.0% / 14.3%, IEC parsing 9.3% / 10.0%, and whole-byte IEC parsing 5.6% / 6.5% on PHP 8.4 / 8.5, respectively. Small metadata-access overhead remains. The legacy-baseline SI parser overhead is not fully eliminated.

This checkpoint refreshes the CI-only dependency pin, not the public Filter API, stable Composer constraint, release metadata or production code. All five existing integration, test, mutation and benchmark workflows must verify the installed Number source against the exact checked-out revision after dependency resolution. Differential and benchmark baselines are verified too when they use the candidate. Existing tests, independent fixtures and all thresholds are unchanged.

Acceptance pending: normal/random/reverse-order Pest, differential compatibility, mutation audit, Iterator integration and benchmark results for the refreshed pin. The original Number mutation workflow still had one unfinished shard at the time of this change; no merge or release authorization is implied.
