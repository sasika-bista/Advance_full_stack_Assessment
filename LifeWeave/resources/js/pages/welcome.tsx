
import { useState } from 'react';
import { getCurrentUser } from '@/lib/auth';

export default function Welcome() {
    const [user, setUser] = useState('');

    async function testCurrentUser() {
        try {
            const data = await getCurrentUser();

            setUser(JSON.stringify(data, null, 2));
        } catch (error: any) {
            setUser(
                JSON.stringify(
                    error.response?.data ?? error.message,
                    null,
                    2
                )
            );
        }
    }

    return (
        <div>
            <h1>LifeWeave - Current User Test</h1>

            <button onClick={testCurrentUser}>
                Get Current User
            </button>

            <pre>{user}</pre>
        </div>
    );
}
