import { Scale } from 'lucide-react';
import LegalPage from '@/components/legal-page';

type Props = {
    legalPage: {
        title: string;
        content: string;
        updated_at: string | null;
    };
};

export default function Terms({ legalPage }: Props) {
    return (
        <LegalPage
            page={legalPage}
            icon={Scale}
            documentTitle="Terms and Conditions"
        />
    );
}
