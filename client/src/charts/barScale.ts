import { BarScale, BarStepRule, ChartPoint } from 'src/charts/types'

export function resolveBarScale(points: ChartPoint[], rules: BarStepRule[]): BarScale {
  const peak = points.reduce((max, point) => Math.max(max, point.value), 0)
  const rule = rules.find(item => item.max === null || peak <= item.max) ?? rules[rules.length - 1]
  const step = rule && rule.step > 0 ? rule.step : 1
  const max = peak <= 0 ? step : Math.ceil(peak / step) * step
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
