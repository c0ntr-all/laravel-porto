export interface ChartPoint {
  label: string
  value: number
}

/**
 * Pick `step` when the largest value is less than or equal to `max`.
 * A rule with `max: null` covers every remaining value.
 */
export interface BarStepRule {
  max: number | null
  step: number
}

export interface BarScale {
  step: number
  max: number
  ticks: number[]
}

/** Listening charts: 1k ticks until a value passes 10k, then 10k ticks. */
export const PLAY_COUNT_STEP_RULES: BarStepRule[] = [
  { max: 10000, step: 1000 },
  { max: null, step: 10000 }
]
