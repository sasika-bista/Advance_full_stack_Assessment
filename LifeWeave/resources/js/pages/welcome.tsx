import { useEffect } from 'react';
import { testApi } from '@/lib/testApi';

export default function Welcome() {
    useEffect(() => {
        testApi();
    }, []);

    return (
        <div>
            <h1>LifeWeave</h1>
            <p>Testing React to Laravel API communication.</p>
        </div>
    );
}