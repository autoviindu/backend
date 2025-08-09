import React, { useState, useEffect } from 'react';
import { 
  CheckCircleIcon, 
  XCircleIcon, 
  ClockIcon, 
  ExclamationTriangleIcon,
  EyeIcon,
  MagnifyingGlassIcon,
  DocumentTextIcon,
  CalendarIcon
} from '@heroicons/react/24/outline';
import toast from 'react-hot-toast';
import { useAuth } from '../hooks/useAuth';

interface ApprovalRequest {
  id: number;
  approvable_type: string;
  approvable_id: number;
  approvable: {
    id: number;
    model?: string;
    title?: string;
    name?: string;
  };
  reviewed_by?: {
    id: number;
    name: string;
    email: string;
  };
  status: 'pending' | 'approved' | 'rejected' | 'revision_requested';
  priority: 'low' | 'normal' | 'high' | 'urgent';
  category: string;
  submission_notes?: string;
  review_notes?: string;
  rejection_reason?: string;
  submitted_at: string;
  reviewed_at?: string;
  approvable_display_name: string;
  priority_color: string;
  status_color: string;
  submitted_ago: string;
  reviewed_ago?: string;
}

const MyRequests: React.FC = () => {
  const [requests, setRequests] = useState<ApprovalRequest[]>([]);
  const [loading, setLoading] = useState(true);
  const [selectedRequest, setSelectedRequest] = useState<ApprovalRequest | null>(null);
  const [showDetails, setShowDetails] = useState(false);
  const { user } = useAuth();

  // Filters
  const [statusFilter, setStatusFilter] = useState('');
  const [modelTypeFilter, setModelTypeFilter] = useState('');
  const [searchQuery, setSearchQuery] = useState('');

  useEffect(() => {
    if (user?.needsApproval) {
      fetchMyRequests();
    }
  }, [statusFilter, modelTypeFilter, searchQuery, user]);

  const fetchMyRequests = async () => {
    try {
      const params = new URLSearchParams();
      if (statusFilter) params.append('status', statusFilter);
      if (modelTypeFilter) params.append('model_type', modelTypeFilter);
      if (searchQuery) params.append('search', searchQuery);

      const response = await fetch(`/api/v1/admin/approvals/my-requests?${params.toString()}`, {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'include'
      });

      if (!response.ok) {
        const errorData = await response.json().catch(() => ({ message: 'Unknown error' }));
        console.error('MyRequests API Error:', response.status, errorData);
        throw new Error(`API Error ${response.status}: ${errorData.message || 'Failed to fetch requests'}`);
      }
      
      const data = await response.json();
      console.log('MyRequests API Response:', data);
      
      if (data.success) {
        setRequests(data.data || []);
      } else {
        console.error('MyRequests API returned success=false:', data);
        toast.error(data.message || 'Failed to load your requests');
      }
    } catch (error) {
      console.error('Error fetching my requests:', error);
      toast.error(error instanceof Error ? error.message : 'Failed to load your requests');
    } finally {
      setLoading(false);
    }
  };

  const viewDetails = async (request: ApprovalRequest) => {
    try {
      const response = await fetch(`/api/v1/admin/approvals/${request.id}`, {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'include'
      });

      if (!response.ok) throw new Error('Failed to fetch details');
      
      const data = await response.json();
      if (data.success) {
        setSelectedRequest(data.data);
        setShowDetails(true);
      }
    } catch (error) {
      console.error('Error fetching details:', error);
      toast.error('Failed to load details');
    }
  };

  const getStatusIcon = (status: string) => {
    switch (status) {
      case 'pending':
        return <ClockIcon className="h-5 w-5 text-yellow-500" />;
      case 'approved':
        return <CheckCircleIcon className="h-5 w-5 text-green-500" />;
      case 'rejected':
        return <XCircleIcon className="h-5 w-5 text-red-500" />;
      case 'revision_requested':
        return <ExclamationTriangleIcon className="h-5 w-5 text-orange-500" />;
      default:
        return <ClockIcon className="h-5 w-5 text-gray-500" />;
    }
  };

  const getStatusBadge = (status: string, color: string) => (
    <span 
      className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium text-white"
      style={{ backgroundColor: color }}
    >
      {status.replace('_', ' ').toUpperCase()}
    </span>
  );

  const getPriorityBadge = (priority: string, color: string) => (
    <span 
      className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium text-white"
      style={{ backgroundColor: color }}
    >
      {priority.toUpperCase()}
    </span>
  );

  const getStatusCounts = () => {
    return {
      total: requests.length,
      pending: requests.filter(r => r.status === 'pending').length,
      approved: requests.filter(r => r.status === 'approved').length,
      rejected: requests.filter(r => r.status === 'rejected').length,
      revision_requested: requests.filter(r => r.status === 'revision_requested').length,
    };
  };

  const statusCounts = getStatusCounts();

  if (!user?.needsApproval) {
    return (
      <div className="min-h-screen bg-gray-50 flex items-center justify-center">
        <div className="text-center">
          <h2 className="text-lg font-medium text-gray-900">Access Denied</h2>
          <p className="text-gray-600 mt-1">This page is only available for moderators.</p>
        </div>
      </div>
    );
  }

  if (loading) {
    return (
      <div className="min-h-screen bg-gray-50 flex items-center justify-center">
        <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-green-600"></div>
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-gray-50">
      {/* Header */}
      <div className="bg-white shadow">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="py-6">
            <div className="flex items-center justify-between">
              <div>
                <h1 className="text-2xl font-bold text-gray-900">My Requests</h1>
                <p className="mt-1 text-sm text-gray-600">
                  Track the status of your submitted content
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>

      {/* Stats Cards */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6">
          <div className="bg-white rounded-lg shadow p-6">
            <div className="flex items-center">
              <div className="p-2 bg-blue-100 rounded-lg">
                <DocumentTextIcon className="h-6 w-6 text-blue-600" />
              </div>
              <div className="ml-4">
                <p className="text-sm font-medium text-gray-600">Total</p>
                <p className="text-2xl font-bold text-gray-900">{statusCounts.total}</p>
              </div>
            </div>
          </div>

          <div className="bg-white rounded-lg shadow p-6">
            <div className="flex items-center">
              <div className="p-2 bg-yellow-100 rounded-lg">
                <ClockIcon className="h-6 w-6 text-yellow-600" />
              </div>
              <div className="ml-4">
                <p className="text-sm font-medium text-gray-600">Pending</p>
                <p className="text-2xl font-bold text-gray-900">{statusCounts.pending}</p>
              </div>
            </div>
          </div>

          <div className="bg-white rounded-lg shadow p-6">
            <div className="flex items-center">
              <div className="p-2 bg-green-100 rounded-lg">
                <CheckCircleIcon className="h-6 w-6 text-green-600" />
              </div>
              <div className="ml-4">
                <p className="text-sm font-medium text-gray-600">Approved</p>
                <p className="text-2xl font-bold text-gray-900">{statusCounts.approved}</p>
              </div>
            </div>
          </div>

          <div className="bg-white rounded-lg shadow p-6">
            <div className="flex items-center">
              <div className="p-2 bg-red-100 rounded-lg">
                <XCircleIcon className="h-6 w-6 text-red-600" />
              </div>
              <div className="ml-4">
                <p className="text-sm font-medium text-gray-600">Rejected</p>
                <p className="text-2xl font-bold text-gray-900">{statusCounts.rejected}</p>
              </div>
            </div>
          </div>

          <div className="bg-white rounded-lg shadow p-6">
            <div className="flex items-center">
              <div className="p-2 bg-orange-100 rounded-lg">
                <ExclamationTriangleIcon className="h-6 w-6 text-orange-600" />
              </div>
              <div className="ml-4">
                <p className="text-sm font-medium text-gray-600">Revision</p>
                <p className="text-2xl font-bold text-gray-900">{statusCounts.revision_requested}</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      {/* Filters */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-6">
        <div className="bg-white rounded-lg shadow p-4">
          <div className="flex items-center space-x-4">
            <div className="flex-1">
              <div className="relative">
                <MagnifyingGlassIcon className="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
                <input
                  type="text"
                  placeholder="Search your requests..."
                  className="pl-10 pr-4 py-2 w-full border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-600 focus:border-transparent"
                  value={searchQuery}
                  onChange={(e) => setSearchQuery(e.target.value)}
                />
              </div>
            </div>

            <select
              className="border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-600"
              value={statusFilter}
              onChange={(e) => setStatusFilter(e.target.value)}
            >
              <option value="">All Status</option>
              <option value="pending">Pending</option>
              <option value="approved">Approved</option>
              <option value="rejected">Rejected</option>
              <option value="revision_requested">Revision Requested</option>
            </select>

            <select
              className="border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-600"
              value={modelTypeFilter}
              onChange={(e) => setModelTypeFilter(e.target.value)}
            >
              <option value="">All Types</option>
              <option value="App\\Models\\NewCars">New Cars</option>
              <option value="App\\Models\\UsedCars">Used Cars</option>
              <option value="App\\Models\\Blog">Blog Posts</option>
            </select>
          </div>
        </div>
      </div>

      {/* Requests Table */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-8">
        <div className="bg-white shadow rounded-lg overflow-hidden">
          <div className="px-4 py-5 sm:p-6">
            <div className="overflow-x-auto">
              <table className="min-w-full divide-y divide-gray-200">
                <thead className="bg-gray-50">
                  <tr>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                      Content
                    </th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                      Status
                    </th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                      Priority
                    </th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                      Submitted
                    </th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                      Reviewed By
                    </th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                      Actions
                    </th>
                  </tr>
                </thead>
                <tbody className="bg-white divide-y divide-gray-200">
                  {requests.map((request) => (
                    <tr key={request.id} className="hover:bg-gray-50">
                      <td className="px-6 py-4 whitespace-nowrap">
                        <div>
                          <div className="text-sm font-medium text-gray-900">
                            {request.approvable.title || request.approvable.model || request.approvable.name || 'Unknown'}
                          </div>
                          <div className="text-sm text-gray-500">
                            {request.approvable_display_name} • {request.category}
                          </div>
                        </div>
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap">
                        <div className="flex items-center space-x-2">
                          {getStatusIcon(request.status)}
                          {getStatusBadge(request.status, request.status_color)}
                        </div>
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap">
                        {getPriorityBadge(request.priority, request.priority_color)}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap">
                        <div className="flex items-center text-sm text-gray-500">
                          <CalendarIcon className="h-4 w-4 mr-1" />
                          {request.submitted_ago}
                        </div>
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {request.reviewed_by ? request.reviewed_by.name : 'Pending'}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm font-medium">
                        <button
                          onClick={() => viewDetails(request)}
                          className="text-green-600 hover:text-green-900 flex items-center space-x-1"
                        >
                          <EyeIcon className="h-4 w-4" />
                          <span>View</span>
                        </button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
              
              {requests.length === 0 && (
                <div className="text-center py-8">
                  <DocumentTextIcon className="h-12 w-12 text-gray-300 mx-auto mb-2" />
                  <p className="text-gray-500">You haven't submitted any requests yet.</p>
                </div>
              )}
            </div>
          </div>
        </div>
      </div>

      {/* Details Modal */}
      {showDetails && selectedRequest && (
        <div className="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
          <div className="relative top-20 mx-auto p-5 border w-11/12 md:w-2/3 lg:w-1/2 shadow-lg rounded-md bg-white">
            <div className="mt-3">
              <div className="flex items-center justify-between mb-4">
                <h3 className="text-lg font-semibold text-gray-900">
                  Request Details
                </h3>
                <button
                  onClick={() => setShowDetails(false)}
                  className="text-gray-400 hover:text-gray-600"
                >
                  <XCircleIcon className="h-6 w-6" />
                </button>
              </div>
              
              <div className="space-y-4">
                <div>
                  <h4 className="font-medium text-gray-700">Content Information</h4>
                  <p className="text-sm text-gray-600">
                    {selectedRequest.approvable_display_name}: {selectedRequest.approvable.title || selectedRequest.approvable.model || selectedRequest.approvable.name}
                  </p>
                </div>

                <div className="grid grid-cols-2 gap-4">
                  <div>
                    <h4 className="font-medium text-gray-700">Status</h4>
                    <div className="flex items-center space-x-2 mt-1">
                      {getStatusIcon(selectedRequest.status)}
                      {getStatusBadge(selectedRequest.status, selectedRequest.status_color)}
                    </div>
                  </div>
                  
                  <div>
                    <h4 className="font-medium text-gray-700">Priority</h4>
                    <div className="mt-1">
                      {getPriorityBadge(selectedRequest.priority, selectedRequest.priority_color)}
                    </div>
                  </div>
                </div>
                
                <div>
                  <h4 className="font-medium text-gray-700">Submission Notes</h4>
                  <p className="text-sm text-gray-600">
                    {selectedRequest.submission_notes || 'No notes provided'}
                  </p>
                </div>

                {selectedRequest.reviewed_by && (
                  <div>
                    <h4 className="font-medium text-gray-700">Reviewed By</h4>
                    <p className="text-sm text-gray-600">
                      {selectedRequest.reviewed_by.name} ({selectedRequest.reviewed_by.email})
                    </p>
                    {selectedRequest.reviewed_ago && (
                      <p className="text-xs text-gray-500">
                        Reviewed {selectedRequest.reviewed_ago}
                      </p>
                    )}
                  </div>
                )}

                {selectedRequest.review_notes && (
                  <div>
                    <h4 className="font-medium text-gray-700">Review Notes</h4>
                    <p className="text-sm text-gray-600">
                      {selectedRequest.review_notes}
                    </p>
                  </div>
                )}

                {selectedRequest.rejection_reason && (
                  <div className="bg-red-50 border border-red-200 rounded-md p-3">
                    <h4 className="font-medium text-red-800">Rejection Reason</h4>
                    <p className="text-sm text-red-700">
                      {selectedRequest.rejection_reason}
                    </p>
                  </div>
                )}
              </div>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};

export default MyRequests;