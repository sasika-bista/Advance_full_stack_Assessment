import { useEffect } from 'react';
import { initializerCsrf } from '@/lib/auth';
export default function Welcome() {
    useEffect(() => {
        initializerCsrf()
        .then(() => console.log("csrf initialization successful"))
        .catch((error) => console.log("csrf initialization failed: ",error));
    }, []);

    return (
        <div>
            <h1>LifeWeave</h1>
            <p>Testing React to Laravel API communication.</p>
        </div>
    );
}