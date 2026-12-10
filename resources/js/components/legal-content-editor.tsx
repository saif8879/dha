import { CKEditor } from '@ckeditor/ckeditor5-react';
import {
    BlockQuote,
    Bold,
    ClassicEditor,
    Essentials,
    Heading,
    Italic,
    Link,
    List,
    Paragraph,
    Table,
    TableToolbar,
} from 'ckeditor5';
import 'ckeditor5/ckeditor5.css';

export default function LegalContentEditor({
    data,
    onChange,
}: {
    data: string;
    onChange: (value: string) => void;
}) {
    return (
        <div className="[&_.ck-editor__editable]:min-h-96 [&_.ck-editor__editable]:text-slate-900">
            <CKEditor
                editor={ClassicEditor}
                data={data}
                config={{
                    licenseKey: 'GPL',
                    plugins: [
                        Essentials,
                        Paragraph,
                        Heading,
                        Bold,
                        Italic,
                        Link,
                        List,
                        BlockQuote,
                        Table,
                        TableToolbar,
                    ],
                    toolbar: [
                        'undo',
                        'redo',
                        '|',
                        'heading',
                        '|',
                        'bold',
                        'italic',
                        'link',
                        '|',
                        'bulletedList',
                        'numberedList',
                        'blockQuote',
                        'insertTable',
                    ],
                    table: {
                        contentToolbar: [
                            'tableColumn',
                            'tableRow',
                            'mergeTableCells',
                        ],
                    },
                }}
                onChange={(_, editor) => onChange(editor.getData())}
            />
        </div>
    );
}
