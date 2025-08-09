import React, { useState, useEffect } from 'react';
import { 
  CheckCircleIcon, 
  XCircleIcon, 
  ClockIcon, 
  ExclamationTriangleIcon,
  ChatBubbleLeftEllipsisIcon,
  EyeIcon,
  FunnelIcon,
  MagnifyingGlassIcon
} from '@heroicons/react/24/outline';
import toast from 'react-hot-toast';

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
  submitted_by: {
    id: number;
    name: string;
    email: string;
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

interface ApprovalStats {
  total: number;
  pending: number;
  approved: number;
  rejected: number;
  revision_requested: number;
  high_priority: number;
  by_model: {
    new_cars: number;
    used_cars: number;
    blog_posts: number;
  };
  recent_activity: {
    today: number;
    this_week: number;
    this_month: number;
  };
  avg_processing_hours: number;
}

const ApprovalDashboard: React.FC = () => {
  const [approvals, setApprovals] = useState<ApprovalRequest[]>([]);
  const [stats, setStats] = useState<ApprovalStats | null>(null);
  const [loading, setLoading] = useState(true);
  const [selectedApproval, setSelectedApproval] = useState<ApprovalRequest | null>(null);
  const [showDetails, setShowDetails] = useState(false);
  const [actionLoading, setActionLoading] = useState<number | null>(null);

  // Filters
  const [statusFilter, setStatusFilter] = useState('');
  const [priorityFilter, setPriorityFilter] = useState('');
  const [modelTypeFilter, setModelTypeFilter] = useState('');
  const [searchQuery, setSearchQuery] = useState('');

  useEffect(() => {
    fetchApprovals();
  }, [statusFilter, priorityFilter, modelTypeFilter, searchQuery]);

  const fetchApprovals = async () => {
    try {
      const params = new URLSearchParams();
      if (statusFilter) params.append('status', statusFilter);
      if (priorityFilter) params.append('priority', priorityFilter);
      if (modelTypeFilter) params.append('model_type', modelTypeFilter);
      if (searchQuery) params.append('search', searchQuery);

      const response = await fetch(`/api/v1/admin/approvals?${params.toString()}`, {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'include'
      });

      if (!response.ok) {
        const errorData = await response.json().catch(() => ({ message: 'Unknown error' }));
        console.error('API Error:', response.status, errorData);
        throw new Error(`API Error ${response.status}: ${errorData.message || 'Failed to fetch approvals'}`);
      }
      
      const data = await response.json();
      console.log('Approvals API Response:', data);
      
      if (data.success) {
        setApprovals(data.data || []);
        setStats(data.stats);
      } else {
        console.error('API returned success=false:', data);
        toast.error(data.message || 'Failed to load approval requests');
      }
    } catch (error) {
      console.error('Error fetching approvals:', error);
      toast.error(error instanceof Error ? error.message : 'Failed to load approval requests');
    } finally {
      setLoading(false);
    }
  };

  const handleApprovalAction = async (
    id: number, 
    action: 'approve' | 'reject' | 'request-revision',
    payload: any = {}
  ) => {
    setActionLoading(id);
    
    try {
      const response = await fetch(`/api/v1/admin/approvals/${id}/${action}`, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'include',
        body: JSON.stringify(payload)
      });

      const data = await response.json();
      
      if (data.success) {
        toast.success(data.message);
        fetchApprovals();
        if (selectedApproval && selectedApproval.id === id) {
          setShowDetails(false);
          setSelectedApproval(null);
        }
      } else {
        toast.error(data.message || 'Action failed');
      }
    } catch (error) {
      console.error('Error performing action:', error);
      toast.error('Action failed');
    } finally {
      setActionLoading(null);
    }
  };

  const viewDetails = async (approval: ApprovalRequest) => {
    try {
      const response = await fetch(`/api/v1/admin/approvals/${approval.id}`, {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'include'
      });

      if (!response.ok) throw new Error('Failed to fetch details');
      
      const data = await response.json();
      if (data.success) {
        setSelectedApproval(data.data);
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

  const getPriorityBadge = (priority: string, color: string) => (
    <span 
      className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium text-white"
      style={{ backgroundColor: color }}
    >
      {priority.toUpperCase()}
    </span>
  );

  const getStatusBadge = (status: string, color: string) => (
    <span 
      className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium text-white"
      style={{ backgroundColor: color }}
    >
      {status.replace('_', ' ').toUpperCase()}
    </span>
  );

  if (loading) {
    return (
      <div className="min-h-screen bg-gray-50 flex items-center justify-center">
        <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-[#116338]"></div>
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-[#FAFCFA]">
      {/* Header */}
      <div className="bg-white shadow">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="py-6">
            <div className="flex items-center justify-between">
              <div>
                <h1 className="text-2xl font-bold text-[#172b16]">Approval Dashboard</h1>
                <p className="mt-1 text-sm text-gray-600">
                  Manage content approval requests from moderators
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>

      {/* Stats Cards */}
      {stats && (
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div className="bg-white rounded-lg shadow p-6">
              <div className="flex items-center">
                <div className="p-2 bg-yellow-100 rounded-lg">
                  <ClockIcon className="h-6 w-6 text-yellow-600" />
                </div>
                <div className="ml-4">
                  <p className="text-sm font-medium text-gray-600">Pending</p>
                  <p className="text-2xl font-bold text-gray-900">{stats.pending}</p>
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
                  <p className="text-2xl font-bold text-gray-900">{stats.approved}</p>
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
                  <p className="text-2xl font-bold text-gray-900">{stats.rejected}</p>
                </div>
              </div>
            </div>

            <div className="bg-white rounded-lg shadow p-6">
              <div className="flex items-center">
                <div className="p-2 bg-orange-100 rounded-lg">
                  <ExclamationTriangleIcon className="h-6 w-6 text-orange-600" />
                </div>
                <div className="ml-4">
                  <p className="text-sm font-medium text-gray-600">High Priority</p>
                  <p className="text-2xl font-bold text-gray-900">{stats.high_priority}</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Filters */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-6">
        <div className="bg-white rounded-lg shadow p-4">
          <div className="flex items-center space-x-4">
            <div className="flex-1">
              <div className="relative">
                <MagnifyingGlassIcon className="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
                <input
                  type="text"
                  placeholder="Search requests..."
                  className="pl-10 pr-4 py-2 w-full border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                  value={searchQuery}
                  onChange={(e) => setSearchQuery(e.target.value)}
                />
              </div>
            </div>

            <select
              className="border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338]"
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
              className="border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338]"
              value={priorityFilter}
              onChange={(e) => setPriorityFilter(e.target.value)}
            >
              <option value="">All Priority</option>
              <option value="urgent">Urgent</option>
              <option value="high">High</option>
              <option value="normal">Normal</option>
              <option value="low">Low</option>
            </select>

            <select
              className="border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338]"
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

      {/* Approvals Table */}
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
                      Submitted By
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
                      Actions
                    </th>
                  </tr>
                </thead>
                <tbody className="bg-white divide-y divide-gray-200">
                  {approvals.map((approval) => (
                    <tr key={approval.id} className="hover:bg-gray-50">
                      <td className="px-6 py-4 whitespace-nowrap">
                        <div>
                          <div className="text-sm font-medium text-gray-900">
                            {approval.approvable.title || approval.approvable.model || approval.approvable.name || 'Unknown'}
                          </div>
                          <div className="text-sm text-gray-500">
                            {approval.approvable_display_name} • {approval.category}
                          </div>
                        </div>
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap">
                        <div>
                          <div className="text-sm font-medium text-gray-900">
                            {approval.submitted_by.name}
                          </div>
                          <div className="text-sm text-gray-500">
                            {approval.submitted_by.email}
                          </div>
                        </div>
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap">
                        <div className="flex items-center space-x-2">
                          {getStatusIcon(approval.status)}
                          {getStatusBadge(approval.status, approval.status_color)}
                        </div>
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap">
                        {getPriorityBadge(approval.priority, approval.priority_color)}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {approval.submitted_ago}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                        <button
                          onClick={() => viewDetails(approval)}
                          className="text-[#116338] hover:text-[#0d4e2a] flex items-center space-x-1"
                        >
                          <EyeIcon className="h-4 w-4" />
                          <span>View</span>
                        </button>
                        
                        {approval.status === 'pending' && (
                          <>
                            <button
                              onClick={() => handleApprovalAction(approval.id, 'approve')}
                              disabled={actionLoading === approval.id}
                              className="text-green-600 hover:text-green-900 disabled:opacity-50"
                            >
                              Approve
                            </button>
                            <button
                              onClick={() => handleApprovalAction(approval.id, 'reject', { reason: 'Rejected by admin' })}
                              disabled={actionLoading === approval.id}
                              className="text-red-600 hover:text-red-900 disabled:opacity-50"
                            >
                              Reject
                            </button>
                          </>
                        )}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
              
              {approvals.length === 0 && (
                <div className="text-center py-8">
                  <p className="text-gray-500">No approval requests found.</p>
                </div>
              )}
            </div>
          </div>
        </div>
      </div>

      {/* Details Modal would go here */}
      {showDetails && selectedApproval && (
        <div className="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
          <div className="relative top-20 mx-auto p-5 border w-11/12 md:w-2/3 lg:w-1/2 shadow-lg rounded-md bg-white">
            <div className="mt-3">
              <div className="flex items-center justify-between mb-4">
                <h3 className="text-lg font-semibold text-gray-900">
                  Approval Request Details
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
                    {selectedApproval.approvable_display_name}: {selectedApproval.approvable.title || selectedApproval.approvable.model || selectedApproval.approvable.name}
                  </p>
                </div>
                
                <div>
                  <h4 className="font-medium text-gray-700">Submission Notes</h4>
                  <p className="text-sm text-gray-600">
                    {selectedApproval.submission_notes || 'No notes provided'}
                  </p>
                </div>
                
                {selectedApproval.status === 'pending' && (
                  <div className="flex space-x-3 pt-4">
                    <button
                      onClick={() => handleApprovalAction(selectedApproval.id, 'approve')}
                      disabled={actionLoading === selectedApproval.id}
                      className="flex-1 bg-green-600 text-white py-2 px-4 rounded-md hover:bg-green-700 disabled:opacity-50"
                    >
                      Approve
                    </button>
                    <button
                      onClick={() => handleApprovalAction(selectedApproval.id, 'reject', { reason: 'Rejected by admin' })}
                      disabled={actionLoading === selectedApproval.id}
                      className="flex-1 bg-red-600 text-white py-2 px-4 rounded-md hover:bg-red-700 disabled:opacity-50"
                    >
                      Reject
                    </button>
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

export default ApprovalDashboard;