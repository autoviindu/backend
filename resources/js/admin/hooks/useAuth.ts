import { useState, useEffect } from 'react';

interface User {
  id: number;
  name: string;
  email: string;
  role: string;
  roles?: string[];
  can_approve?: boolean;
  needs_approval?: boolean;
  pending_approvals_count?: number;
  my_requests_count?: number;
  avatar?: string;
  created_at: string;
  updated_at: string;
}

interface AuthState {
  user: User | null;
  loading: boolean;
  error: string | null;
}

export const useAuth = () => {
  const [authState, setAuthState] = useState<AuthState>({
    user: null,
    loading: true,
    error: null
  });

  useEffect(() => {
    fetchUser();
  }, []);

  const fetchUser = async () => {
    try {
      const response = await fetch('/api/v1/user', {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'include'
      });

      if (response.ok) {
        const userData = await response.json();
        
        // Enrich user data with role-based properties
        const enrichedUser: User = {
          ...userData.data,
          can_approve: hasRole(userData.data, ['admin', 'super_admin']),
          needs_approval: hasRole(userData.data, ['moderator']),
        };

        // Fetch additional counts if user can approve or needs approval
        if (enrichedUser.can_approve) {
          const approvalStats = await fetchApprovalStats();
          enrichedUser.pending_approvals_count = approvalStats.pending || 0;
        }

        if (enrichedUser.needs_approval) {
          const myRequestsStats = await fetchMyRequestsStats();
          enrichedUser.my_requests_count = myRequestsStats.total || 0;
        }

        setAuthState({
          user: enrichedUser,
          loading: false,
          error: null
        });
      } else if (response.status === 401) {
        // Unauthorized - redirect to login
        window.location.href = '/login';
      } else {
        setAuthState({
          user: null,
          loading: false,
          error: 'Failed to fetch user data'
        });
      }
    } catch (error) {
      console.error('Auth error:', error);
      setAuthState({
        user: null,
        loading: false,
        error: 'Network error'
      });
    }
  };

  const fetchApprovalStats = async () => {
    try {
      const response = await fetch('/api/v1/admin/approvals/stats', {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'include'
      });
      if (response.ok) {
        const data = await response.json();
        return data.data || {};
      }
    } catch (error) {
      console.error('Failed to fetch approval stats:', error);
    }
    return {};
  };

  const fetchMyRequestsStats = async () => {
    try {
      const response = await fetch('/api/v1/admin/approvals/my-requests?per_page=1', {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'include'
      });
      if (response.ok) {
        const data = await response.json();
        return { total: data.pagination?.total || 0 };
      }
    } catch (error) {
      console.error('Failed to fetch my requests stats:', error);
    }
    return { total: 0 };
  };

  const hasRole = (user: any, roles: string[]): boolean => {
    if (!user) return false;
    
    // Check if user has role property
    if (user.role) {
      return roles.includes(user.role);
    }
    
    // Check if user has roles array
    if (user.roles && Array.isArray(user.roles)) {
      return user.roles.some((role: any) => {
        const roleName = typeof role === 'string' ? role : role.name;
        return roles.includes(roleName);
      });
    }
    
    return false;
  };

  const logout = async () => {
    try {
      await fetch('/api/v1/logout', {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'include'
      });
    } catch (error) {
      console.error('Logout error:', error);
    } finally {
      // Redirect to login regardless of API response
      window.location.href = '/login';
    }
  };

  const canAccess = (requiredRoles: string[]): boolean => {
    return authState.user ? hasRole(authState.user, requiredRoles) : false;
  };

  const canApprove = (): boolean => {
    return authState.user?.can_approve || false;
  };

  const needsApproval = (): boolean => {
    return authState.user?.needs_approval || false;
  };

  return {
    user: authState.user,
    loading: authState.loading,
    error: authState.error,
    logout,
    canAccess,
    canApprove: canApprove(),
    needsApproval: needsApproval(),
    refetch: fetchUser
  };
};