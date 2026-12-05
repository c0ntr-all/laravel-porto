import { describe, expect, it } from 'vitest'
import { resolveBarScale } from 'src/charts/barScale'
import { PLAY_COUNT_STEP_RULES } from 'src/charts/types'

describe('resolveBarScale', () => {
  it('uses a 1k step when every value is within 10k', () => {
    const scale = resolveBarScale(
      [{ label: '2024', value: 2500 }, { label: '2025', value: 10000 }],
      PLAY_COUNT_STEP_RULES
    )

    expect(scale.step).toBe(1000)
    expect(scale.max).toBe(10000)
    expect(scale.ticks).toEqual([0, 1000, 2000, 3000, 4000, 5000, 6000, 7000, 8000, 9000, 10000])
  })

  it('uses a 10k step when any value is above 10k', () => {
    const scale = resolveBarScale(
      [{ label: '2024', value: 1000 }, { label: '2025', value: 12000 }],
      PLAY_COUNT_STEP_RULES
    )

    expect(scale.step).toBe(10000)
    expect(scale.max).toBe(20000)
    expect(scale.ticks).toEqual([0, 10000, 20000])
  })
})
