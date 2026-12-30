"""Exchange rates: a loan's own rate when it is plausible, otherwise the median rate of Micro loans in the nearest month."""
import statistics
from collections import defaultdict


def plausible(rate):
    return bool(rate) and 100 < rate < 30000


class Rates:
    def __init__(self, loans):
        """loans: (year, month, rate) of every loan, so that each period uses the same rates."""
        months = defaultdict(list)
        for y, mo, rate in loans:
            if plausible(rate):
                months[(y, mo)].append(rate)
        self.median = {k: statistics.median(v) for k, v in months.items()}

    def at(self, y, mo, own=None):
        if plausible(own):
            return own
        k = y * 12 + mo
        return self.median[min(self.median, key=lambda z: abs(z[0] * 12 + z[1] - k))]
