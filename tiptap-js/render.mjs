// Converts Tiptap JSON to HTML (or HTML to JSON with --html) using the official JS packages.
//
//   node render.mjs doc.json           JSON file → HTML
//   echo '{"type":"doc",...}' | node render.mjs
//   node render.mjs --html page.html   HTML file → JSON
//
// JSON input may be a full document or an array of block nodes.
// Schema problems (e.g. a mark listed twice) are reported on stderr; the output is still rendered.
import { readFileSync } from 'node:fs'
import { generateHTML, generateJSON } from '@tiptap/html'
import { getSchema } from '@tiptap/core'
import extensions from './extensions.mjs'

const args = process.argv.slice(2)
const fromHTML = args.includes('--html')
const file = args.find(arg => !arg.startsWith('--'))
const input = readFileSync(file ?? 0, 'utf8')

if (fromHTML) {
  console.log(JSON.stringify(generateJSON(input, extensions), null, 2))
} else {
  const parsed = JSON.parse(input)
  const doc = Array.isArray(parsed) ? { type: 'doc', content: parsed } : parsed

  try {
    getSchema(extensions).nodeFromJSON(doc).check()
  } catch (error) {
    console.error(`schema check failed: ${error.message}`)
  }

  console.log(generateHTML(doc, extensions))
}
