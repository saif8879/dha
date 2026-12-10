import { ShieldCheck } from 'lucide-react';
import LegalPage from '@/components/legal-page';

type Props = {
    legalPage: {
        title: string;
        content: string;
        updated_at: string | null;
    };
};

export default function PrivacyPolicy({ legalPage }: Props) {
    return (
        <LegalPage
            page={legalPage}
            icon={ShieldCheck}
            documentTitle="Privacy Policy"
        />
    );
}
