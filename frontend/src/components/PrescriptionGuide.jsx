// In the same order as the inputs in the form. The ranges are what most slips
// show, not limits: RecordValidator on the server decides what is accepted.
const FIELDS = [
  {
    term: 'Sphere', slip: 'SPH',
    description: 'The main lens power. Minus corrects nearsightedness, plus corrects farsightedness. PL or plano means 0.00.',
    range: '−6.00 to +4.00, in steps of 0.25',
  },
  {
    term: 'Cylinder', slip: 'CYL',
    description: 'The extra power that corrects astigmatism. Blank, DS or SPH means none: leave it and the axis empty.',
    range: '−0.25 to −2.50, in steps of 0.25',
  },
  {
    term: 'Axis', slip: 'AX or ×',
    description: 'The direction of the cylinder, in degrees. Only used together with a cylinder.',
    range: '1 to 180, whole numbers',
  },
  {
    term: 'Add', slip: 'ADD',
    description: 'Extra power for reading, in bifocal and progressive lenses. Usually the same for both eyes, and blank if you only need one distance.',
    range: '+0.75 to +3.00, in steps of 0.25',
  },
  {
    term: 'Prism', slip: 'PRISM or Δ',
    description: 'Shifts the image so that both eyes work together, for example against double vision.',
    range: 'Usually blank, otherwise 0.50 to 5.00',
  },
  {
    term: 'Base', slip: 'BU, BD, BI, BO',
    description: 'The direction of the prism. In is towards the nose, out is towards the ear. Only used together with a prism.',
    range: 'Up, down, in or out',
  },
  {
    term: 'PD', slip: 'PD',
    description: 'Pupillary distance: from the middle of your nose to each pupil, so the lenses are centred.',
    range: '27 to 37 mm for each eye, or 54 to 74 mm for both together',
  },
]

/** Explains each field of a glasses prescription. Closed until you need it. */
export default function PrescriptionGuide() {
  return (
    <details className="guide">
      <summary>What do these values mean?</summary>
      <p>On your slip, OD (or R) is your right eye and OS (or L) is your left eye.</p>
      <table>
        <thead>
          <tr><th scope="col">Term</th><th scope="col">Description</th><th scope="col">Value range</th></tr>
        </thead>
        <tbody>
          {FIELDS.map(({ term, slip, description, range }) => (
            <tr key={term}>
              <th scope="row">{term}{slip.toLowerCase() !== term.toLowerCase() && <span>{slip}</span>}</th>
              <td>{description}</td>
              <td>{range}</td>
            </tr>
          ))}
        </tbody>
      </table>
      <p>These are common ranges for adults, so yours can differ. If you cannot read a value, ask your clinic instead of guessing.</p>
    </details>
  )
}
