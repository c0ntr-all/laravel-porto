import { describe, expect, it } from 'vitest'
import { resolveBarScale } from 'src/charts/barScale'

describe('resolveBarScale', () => {
  it('splits a peak of 85 into five bands of 20', () => {
    const scale = resolveBarScale([{ label: 'period', value: 85 }])

    expect(scale.step).toBe(20)
    expect(scale.max).toBe(100)
    expect(scale.ticks).toEqual([0, 20, 40, 60, 80, 100])
  })

  it('splits a peak of 960 into five bands of 250', () => {
    const scale = resolveBarScale([{ label: 'period', value: 960 }])

    expect(scale.step).toBe(250)
    expect(scale.max).toBe(1250)
    expect(scale.ticks).toEqual([0, 250, 500, 750, 1000, 1250])
  })
})
