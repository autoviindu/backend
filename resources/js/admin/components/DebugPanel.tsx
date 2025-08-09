import React, { useState, useEffect } from 'react';
import { useAuth } from '../hooks/useAuth';

const DebugPanel: React.FC = () => {
  const [debugInfo, setDebugInfo] = useState<any>(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const { user } = useAuth();

  const testAPI = async () => {
    setLoading(true);
    setError(null);
    
    try {
      const response = await fetch('/api/v1/admin/approvals/debug', {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'include'
      });

      if (!response.ok) {
        const errorData = await response.json().catch(() => ({ message: 'Unknown error' }));
        throw new Error(`API Error ${response.status}: ${errorData.message || 'Failed to fetch debug info'}`);
      }

      const data = await response.json();
      setDebugInfo(data);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Unknown error occurred');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    testAPI();
  }, []);

  return (
    <div className="bg-white shadow rounded-lg p-6">
      <div className="flex items-center justify-between mb-4">
        <h2 className="text-lg font-medium text-gray-900">API Debug Panel</h2>
        <button
          onClick={testAPI}
          disabled={loading}
          className="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:opacity-50"
        >
          {loading ? 'Testing...' : 'Test API'}
        </button>
      </div>

      {error && (
        <div className="mb-4 p-4 bg-red-50 border border-red-200 rounded-md">
          <h3 className="font-medium text-red-800">Error:</h3>
          <p className="text-red-700 text-sm mt-1">{error}</p>
        </div>
      )}

      <div className="space-y-4">
        <div>
          <h3 className="font-medium text-gray-700">Frontend Auth State:</h3>
          <pre className="mt-1 p-3 bg-gray-100 rounded text-sm overflow-auto">
            {JSON.stringify({
              user: user ? {
                id: user.id,
                name: user.name,
                email: user.email,
                role: user.role,
                can_approve: user.can_approve,
                needs_approval: user.needs_approval,
                pending_approvals_count: user.pending_approvals_count,
                my_requests_count: user.my_requests_count,
              } : null,
              loading: false,
            }, null, 2)}
          </pre>
        </div>

        {debugInfo && (
          <div>
            <h3 className="font-medium text-gray-700">Backend Debug Info:</h3>
            <pre className="mt-1 p-3 bg-gray-100 rounded text-sm overflow-auto">
              {JSON.stringify(debugInfo, null, 2)}
            </pre>
          </div>
        )}
      </div>
    </div>
  );
};

export default DebugPanel;