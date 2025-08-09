import React from 'react';
import ReactDOM from 'react-dom/client';
import { BrowserRouter as Router, Routes, Route, Navigate } from 'react-router-dom';
import { Toaster } from 'react-hot-toast';
import AdminLayout from './admin/layouts/AdminLayout';
import ApprovalDashboard from './admin/components/ApprovalDashboard';
import MyRequests from './admin/components/MyRequests';
import DebugPanel from './admin/components/DebugPanel';
import { useAuth } from './admin/hooks/useAuth';

// Loading component
const LoadingSpinner: React.FC = () => (
  <div className="min-h-screen bg-gray-50 flex items-center justify-center">
    <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-green-600"></div>
  </div>
);

// Protected Route wrapper
const ProtectedRoute: React.FC<{ children: React.ReactNode; requiredRoles?: string[] }> = ({ 
  children, 
  requiredRoles 
}) => {
  const { user, loading, canAccess } = useAuth();
  
  if (loading) return <LoadingSpinner />;
  
  if (!user) {
    window.location.href = '/login';
    return null;
  }
  
  if (requiredRoles && !canAccess(requiredRoles)) {
    return (
      <AdminLayout title="Access Denied">
        <div className="text-center py-12">
          <h2 className="text-lg font-medium text-gray-900">Access Denied</h2>
          <p className="text-gray-600 mt-1">You don't have permission to view this page.</p>
        </div>
      </AdminLayout>
    );
  }
  
  return <>{children}</>;
};

// Dashboard component - determines which dashboard to show based on role
const Dashboard: React.FC = () => {
  const { user } = useAuth();
  
  if (!user) return <LoadingSpinner />;
  
  // If user can approve, show the approval dashboard
  if (user.can_approve) {
    return (
      <AdminLayout title="Approval Dashboard">
        <ApprovalDashboard />
      </AdminLayout>
    );
  }
  
  // If user needs approval (moderator), show their requests
  if (user.needs_approval) {
    return (
      <AdminLayout title="My Requests">
        <MyRequests />
      </AdminLayout>
    );
  }
  
  // Default dashboard for other users
  return (
    <AdminLayout title="Dashboard">
      <div className="bg-white shadow rounded-lg p-6">
        <h2 className="text-lg font-medium text-gray-900 mb-4">Welcome to Admin Dashboard</h2>
        <p className="text-gray-600">Select a section from the navigation menu.</p>
      </div>
    </AdminLayout>
  );
};

// Main App component
const AdminApp: React.FC = () => {
  return (
    <Router>
      <div className="App">
        <Toaster 
          position="top-right"
          toastOptions={{
            duration: 4000,
            style: {
              background: '#363636',
              color: '#fff',
            },
            success: {
              style: {
                background: '#10b981',
              },
            },
            error: {
              style: {
                background: '#ef4444',
              },
            },
          }}
        />
        
        <Routes>
          {/* Dashboard route */}
          <Route 
            path="/admin/dashboard" 
            element={
              <ProtectedRoute>
                <Dashboard />
              </ProtectedRoute>
            } 
          />
          
          {/* Approval routes */}
          <Route 
            path="/admin/approvals" 
            element={
              <ProtectedRoute requiredRoles={['admin', 'super_admin']}>
                <AdminLayout title="Approval Dashboard">
                  <ApprovalDashboard />
                </AdminLayout>
              </ProtectedRoute>
            } 
          />
          
          <Route 
            path="/admin/approvals/my-requests" 
            element={
              <ProtectedRoute requiredRoles={['moderator']}>
                <AdminLayout title="My Requests">
                  <MyRequests />
                </AdminLayout>
              </ProtectedRoute>
            } 
          />
          
          <Route 
            path="/admin/approvals/stats" 
            element={
              <ProtectedRoute requiredRoles={['admin', 'super_admin']}>
                <AdminLayout title="Approval Statistics">
                  <div className="bg-white shadow rounded-lg p-6">
                    <h2 className="text-lg font-medium text-gray-900 mb-4">Approval Statistics</h2>
                    <p className="text-gray-600">Statistics component will be added here.</p>
                  </div>
                </AdminLayout>
              </ProtectedRoute>
            } 
          />

          {/* Cars management routes (placeholder) */}
          <Route 
            path="/admin/cars/*" 
            element={
              <ProtectedRoute>
                <AdminLayout title="Cars Management">
                  <div className="bg-white shadow rounded-lg p-6">
                    <h2 className="text-lg font-medium text-gray-900 mb-4">Cars Management</h2>
                    <p className="text-gray-600">Cars management components will be added here.</p>
                  </div>
                </AdminLayout>
              </ProtectedRoute>
            } 
          />

          {/* Content management routes (placeholder) */}
          <Route 
            path="/admin/content/*" 
            element={
              <ProtectedRoute>
                <AdminLayout title="Content Management">
                  <div className="bg-white shadow rounded-lg p-6">
                    <h2 className="text-lg font-medium text-gray-900 mb-4">Content Management</h2>
                    <p className="text-gray-600">Content management components will be added here.</p>
                  </div>
                </AdminLayout>
              </ProtectedRoute>
            } 
          />

          {/* Users management */}
          <Route 
            path="/admin/users" 
            element={
              <ProtectedRoute requiredRoles={['admin', 'super_admin']}>
                <AdminLayout title="User Management">
                  <div className="bg-white shadow rounded-lg p-6">
                    <h2 className="text-lg font-medium text-gray-900 mb-4">User Management</h2>
                    <p className="text-gray-600">User management component will be added here.</p>
                  </div>
                </AdminLayout>
              </ProtectedRoute>
            } 
          />

          {/* Settings */}
          <Route 
            path="/admin/settings/*" 
            element={
              <ProtectedRoute requiredRoles={['super_admin']}>
                <AdminLayout title="Settings">
                  <div className="bg-white shadow rounded-lg p-6">
                    <h2 className="text-lg font-medium text-gray-900 mb-4">Settings</h2>
                    <p className="text-gray-600">Settings components will be added here.</p>
                  </div>
                </AdminLayout>
              </ProtectedRoute>
            } 
          />

          {/* Debug Panel */}
          <Route 
            path="/admin/debug" 
            element={
              <ProtectedRoute>
                <AdminLayout title="Debug Panel">
                  <DebugPanel />
                </AdminLayout>
              </ProtectedRoute>
            } 
          />
          
          {/* Default redirect to dashboard */}
          <Route path="/admin" element={<Navigate to="/admin/dashboard" replace />} />
          
          {/* Catch all redirect */}
          <Route path="*" element={<Navigate to="/admin/dashboard" replace />} />
        </Routes>
      </div>
    </Router>
  );
};

// Initialize the React app
const container = document.getElementById('admin-app');
if (container) {
  const root = ReactDOM.createRoot(container);
  root.render(<AdminApp />);
}