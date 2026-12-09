"""Verify the report checker accepts only complete mutation counts."""

import importlib.util
import unittest
from pathlib import Path

spec = importlib.util.spec_from_file_location("mutation_summary", Path(__file__).with_name("summarize-mutations.py"))
module = importlib.util.module_from_spec(spec)
spec.loader.exec_module(module)


class MutationSummaryTest(unittest.TestCase):
    def report(self, generated=10, counts="6 tested, 2 untested, 1 uncovered, 1 timeout", score="70.00"):
        return f"{generated} Mutations for 3 Files created\nMutations: {counts}\nScore: {score}%\n"

    def test_includes_uncovered_and_does_not_count_timeout_as_detection(self):
        generated, files, counts = module.summarize(self.report())
        self.assertEqual((generated, files), (10, 3))
        self.assertEqual(counts, {"tested": 6, "untested": 2, "uncovered": 1, "timeout": 1, "pending": 0})
        self.assertEqual(100 * counts["tested"] / generated, 60.0)

    def test_all_detected(self):
        self.assertEqual(module.summarize(self.report(counts="10 tested", score="100"))[2]["tested"], 10)

    def test_rejects_missing_incomplete_pending_or_inconsistent_reports(self):
        invalid = [
            "",
            self.report(generated=11),
            self.report(counts="6 tested, 2 untested, 1 uncovered, 1 pending", score="60"),
            self.report(counts="6 tested, 2 tested, 1 uncovered, 1 timeout"),
            self.report(score="90"),
            self.report() + self.report(),
            self.report(generated=0, counts="0 tested", score="0"),
        ]
        for log in invalid:
            with self.subTest(log=log):
                with self.assertRaises(ValueError):
                    module.summarize(log)


if __name__ == "__main__":
    unittest.main()
