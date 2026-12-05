// Official Tiptap extensions matching the ones tiptap-php ships.
// Change options here to mirror the PHP Editor configuration you compare against.
import StarterKit from '@tiptap/starter-kit'
import { TextStyle, Color, FontFamily } from '@tiptap/extension-text-style'
import TextAlign from '@tiptap/extension-text-align'
import Highlight from '@tiptap/extension-highlight'
import Subscript from '@tiptap/extension-subscript'
import Superscript from '@tiptap/extension-superscript'
import { Table, TableRow, TableHeader, TableCell } from '@tiptap/extension-table'
import Image from '@tiptap/extension-image'
import Mention from '@tiptap/extension-mention'
import { Details, DetailsSummary, DetailsContent } from '@tiptap/extension-details'
import { TaskList, TaskItem } from '@tiptap/extension-list'

export default [
  StarterKit,
  TextStyle,
  Color,
  FontFamily,
  TextAlign.configure({ types: ['heading', 'paragraph'] }),
  Highlight.configure({ multicolor: true }),
  Subscript,
  Superscript,
  Table,
  TableRow,
  TableHeader,
  TableCell,
  Image,
  Mention,
  Details,
  DetailsSummary,
  DetailsContent,
  TaskList,
  TaskItem,
]
