import { BarScale, ChartPoint } from 'src/charts/types'

const BANDS = 5

/**
 * Five equal bands whose step is the smallest chart-round number that still
 * covers the peak. Round numbers are 1, 2 and 5 per decade, with 25 kept and
 * 200 replaced by 250 so a peak of 85 lands on 20 and a peak of 960 lands on 250.
 */
export function resolveBarScale(points: ChartPoint[]): BarScale {
  const peak = points.reduce((max, point) => Math.max(max, point.value), 0)
  const step = niceStep(peak)
  const max = step * BANDS
  const ticks: number[] = []

  for (let tick = 0; tick <= max; tick += step) {
    ticks.push(tick)
  }

  return { step, max, ticks }
}

export function formatPlayCountTick(value: number): string {
  if (value === 0) {
    return '0'
  }

  if (value % 1000 === 0) {
    return `${value / 1000}k`
  }

  return String(value)
}

function niceStep(peak: number): number {
  if (peak <= 0) {
    return 1
  }

  const raw = peak / BANDS
  let magnitude = 1

  while (magnitude <= raw * 10) {
    const candidates = chartSteps(magnitude)
    const step = candidates.find(candidate => candidate >= raw)
    if (step !== undefined) {
      return step
    }
    magnitude *= 10
  }

  return magnitude
}

function chartSteps(magnitude: number): number[] {
  if (magnitude >= 100) {
    return [magnitude, magnitude * 2.5, magnitude * 5]
  }

  if (magnitude >= 10) {
    return [magnitude, magnitude * 2, magnitude * 2.5, magnitude * 5]
  }

  return [magnitude, magnitude * 2, magnitude * 5]
}
