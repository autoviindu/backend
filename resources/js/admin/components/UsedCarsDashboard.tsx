import React, { useState, useEffect } from 'react';
import { 
  PlusIcon,
  EyeIcon,
  PencilIcon,
  TrashIcon,
  FunnelIcon,
  MagnifyingGlassIcon,
  ChevronUpIcon,
  ChevronDownIcon,
  PhotoIcon,
  DocumentIcon,
  CheckBadgeIcon,
  ExclamationCircleIcon
} from '@heroicons/react/24/outline';
import toast from 'react-hot-toast';
import { generateUsedCarUrl } from '../../../lib/used-car-urls';

interface UsedCar {
  id: number;
  slug: string;
  brand: {
    id: number;
    name: string;
  };
  model: string;
  variant?: string;
  manufacture_year: number;
  registration_year: number;
  asking_price: number;
  formatted_price: string;
  odometer_reading: number;
  fuel_type: string;
  transmission_type: string;
  number_of_owners: number;
  accident_free: boolean;
  deal_quality: string;
  priority_score?: number;
  market_position?: string;
  condition_grade?: string;
  inspection_status?: string;
  warranty_status?: string;
  status: string;
  primary_image_url: string;
  seller: {
    id: number;
    seller_type: string;
    primary_contact_person: string;
    primary_phone: string;
    city: string;
    state_province: string;
    verified_seller?: boolean;
  };
  latest_inspection?: {
    id: number;
    overall_condition: number;
    inspection_date: string;
  };
  active_warranty?: {
    id: number;
    warranty_type: string;
    warranty_end_date?: string;
  };
  created_at: string;
}

interface Stats {
  total: number;
  available: number;
  verified: number;
  great_deals: number;
  by_type: Record<string, number>;
  by_fuel_type: Record<string, number>;
  price_ranges: {
    under_1m: number;
    '1m_to_3m': number;
    '3m_to_5m': number;
    above_5m: number;
  };
  this_month: number;
  avg_price: number;
  avg_mileage: number;
}

const UsedCarsDashboard: React.FC = () => {
  const [cars, setCars] = useState<UsedCar[]>([]);
  const [stats, setStats] = useState<Stats | null>(null);
  const [loading, setLoading] = useState(true);
  const [actionLoading, setActionLoading] = useState<number | null>(null);

  // Filters
  const [statusFilter, setStatusFilter] = useState('');
  const [brandFilter, setBrandFilter] = useState('');
  const [fuelTypeFilter, setFuelTypeFilter] = useState('');
  const [searchQuery, setSearchQuery] = useState('');
  const [sortBy, setSortBy] = useState('created_at');
  const [sortOrder, setSortOrder] = useState<'asc' | 'desc'>('desc');

  // Pagination
  const [currentPage, setCurrentPage] = useState(1);
  const [totalPages, setTotalPages] = useState(1);
  const [perPage] = useState(20);

  useEffect(() => {
    fetchUsedCars();
  }, [statusFilter, brandFilter, fuelTypeFilter, searchQuery, sortBy, sortOrder, currentPage]);

  const fetchUsedCars = async () => {
    try {
      setLoading(true);
      const params = new URLSearchParams({
        page: currentPage.toString(),
        per_page: perPage.toString(),
        sort_by: sortBy,
        sort_order: sortOrder,
        ...(statusFilter && { status: statusFilter }),
        ...(brandFilter && { brand_id: brandFilter }),
        ...(fuelTypeFilter && { fuel_type: fuelTypeFilter }),
        ...(searchQuery && { search: searchQuery }),
      });

      const response = await fetch(`/api/v1/admin/used-cars?${params.toString()}`, {
        headers: {
          'Authorization': `Bearer ${localStorage.getItem('token')}`,
          'Accept': 'application/json',
        }
      });

      if (!response.ok) throw new Error('Failed to fetch used cars');
      
      const data = await response.json();
      if (data.success) {
        setCars(data.data);
        setTotalPages(data.pagination?.last_page || 1);
        
        // Fetch stats if first page
        if (currentPage === 1) {
          fetchStats();
        }
      }
    } catch (error) {
      console.error('Error fetching used cars:', error);
      toast.error('Failed to load used cars');
    } finally {
      setLoading(false);
    }
  };

  const fetchStats = async () => {
    try {
      const response = await fetch('/api/v1/admin/used-cars/stats', {
        headers: {
          'Authorization': `Bearer ${localStorage.getItem('token')}`,
          'Accept': 'application/json',
        }
      });

      if (!response.ok) throw new Error('Failed to fetch stats');
      
      const data = await response.json();
      if (data.success) {
        setStats(data.data);
      }
    } catch (error) {
      console.error('Error fetching stats:', error);
    }
  };

  const handleSort = (field: string) => {
    if (sortBy === field) {
      setSortOrder(sortOrder === 'asc' ? 'desc' : 'asc');
    } else {
      setSortBy(field);
      setSortOrder('desc');
    }
  };

  const handleDelete = async (id: number) => {
    if (!confirm('Are you sure you want to delete this used car listing?')) {
      return;
    }

    setActionLoading(id);
    
    try {
      const response = await fetch(`/api/v1/admin/used-cars/${id}`, {
        method: 'DELETE',
        headers: {
          'Authorization': `Bearer ${localStorage.getItem('token')}`,
          'Accept': 'application/json',
        }
      });

      const data = await response.json();
      
      if (data.success) {
        toast.success('Used car deleted successfully');
        fetchUsedCars();
      } else {
        toast.error(data.message || 'Failed to delete used car');
      }
    } catch (error) {
      console.error('Error deleting used car:', error);
      toast.error('Failed to delete used car');
    } finally {
      setActionLoading(null);
    }
  };

  const getSortIcon = (field: string) => {
    if (sortBy !== field) return null;
    return sortOrder === 'asc' ? 
      <ChevronUpIcon className="h-4 w-4" /> : 
      <ChevronDownIcon className="h-4 w-4" />;
  };

  const getStatusBadge = (status: string) => {
    const colors = {
      active: 'bg-green-100 text-green-800',
      inactive: 'bg-gray-100 text-gray-800',
      sold: 'bg-blue-100 text-blue-800',
      archived: 'bg-red-100 text-red-800',
      pending_approval: 'bg-yellow-100 text-yellow-800',
    };

    return (
      <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${colors[status as keyof typeof colors] || 'bg-gray-100 text-gray-800'}`}>
        {status.replace('_', ' ').toUpperCase()}
      </span>
    );
  };

  const getDealQualityBadge = (dealQuality: string) => {
    const colors = {
      'Great Deal': 'bg-green-100 text-green-800',
      'Good Deal': 'bg-blue-100 text-blue-800',
      'Fair Deal': 'bg-yellow-100 text-yellow-800',
      'High Price': 'bg-orange-100 text-orange-800',
      'Overpriced': 'bg-red-100 text-red-800',
    };

    return (
      <span className={`inline-flex items-center px-2 py-1 rounded-full text-xs font-medium ${colors[dealQuality as keyof typeof colors] || 'bg-gray-100 text-gray-800'}`}>
        {dealQuality}
      </span>
    );
  };

  const handleViewCar = (car: UsedCar) => {
    const carUrl = generateUsedCarUrl({
      slug: car.slug,
      brand: car.brand.name,
      model: car.model,
      manufacture_year: car.manufacture_year
    });
    window.open(carUrl, '_blank');
  };

  if (loading && currentPage === 1) {
    return (
      <div className="min-h-screen bg-[#f7f7f2] flex items-center justify-center">
        <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-[#116338]"></div>
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-[#f7f7f2]">
      {/* Header */}
      <div className="bg-white shadow">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="py-6">
            <div className="flex items-center justify-between">
              <div>
                <h1 className="text-2xl font-bold text-[#172b16]">Used Cars Management</h1>
                <p className="mt-1 text-sm text-gray-600">
                  Manage used car listings, sellers, and inventory
                </p>
              </div>
              <button
                onClick={() => window.location.href = '/admin/used-cars-v2/new'}
                className="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-[#116338] hover:bg-[#0d4e2a] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#116338]"
              >
                <PlusIcon className="h-4 w-4 mr-2" />
                Add Used Car
              </button>
            </div>
          </div>
        </div>
      </div>

      {/* Stats Cards */}
      {stats && (
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div className="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
              <div className="flex items-center">
                <div className="flex-shrink-0">
                  <div className="p-3 bg-gradient-to-br from-[#116338] to-[#1a7a47] rounded-xl">
                    <svg className="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                  </div>
                </div>
                <div className="ml-4">
                  <p className="text-sm font-medium text-gray-600">Total Listings</p>
                  <p className="text-2xl font-bold text-[#172b16]">{stats.total}</p>
                </div>
              </div>
            </div>

            <div className="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
              <div className="flex items-center">
                <div className="flex-shrink-0">
                  <div className="p-3 bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-xl">
                    <CheckBadgeIcon className="h-6 w-6 text-white" />
                  </div>
                </div>
                <div className="ml-4">
                  <p className="text-sm font-medium text-gray-600">Available</p>
                  <p className="text-2xl font-bold text-[#172b16]">{stats.available}</p>
                </div>
              </div>
            </div>

            <div className="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
              <div className="flex items-center">
                <div className="flex-shrink-0">
                  <div className="p-3 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl">
                    <ExclamationCircleIcon className="h-6 w-6 text-white" />
                  </div>
                </div>
                <div className="ml-4">
                  <p className="text-sm font-medium text-gray-600">Great Deals</p>
                  <p className="text-2xl font-bold text-[#172b16]">{stats.great_deals}</p>
                </div>
              </div>
            </div>

            <div className="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
              <div className="flex items-center">
                <div className="flex-shrink-0">
                  <div className="p-3 bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl">
                    <svg className="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1" />
                    </svg>
                  </div>
                </div>
                <div className="ml-4">
                  <p className="text-sm font-medium text-gray-600">Avg Price</p>
                  <p className="text-2xl font-bold text-[#172b16]">NPR {Math.round(stats.avg_price / 100000)}L</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Filters */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-6">
        <div className="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div className="relative">
              <MagnifyingGlassIcon className="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
              <input
                type="text"
                placeholder="Search cars..."
                className="pl-10 pr-4 py-2 w-full border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
              />
            </div>

            <select
              className="border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
              value={statusFilter}
              onChange={(e) => setStatusFilter(e.target.value)}
            >
              <option value="">All Status</option>
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
              <option value="sold">Sold</option>
              <option value="archived">Archived</option>
              <option value="pending_approval">Pending Approval</option>
            </select>

            <select
              className="border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
              value={fuelTypeFilter}
              onChange={(e) => setFuelTypeFilter(e.target.value)}
            >
              <option value="">All Fuel Types</option>
              <option value="Petrol">Petrol</option>
              <option value="Diesel">Diesel</option>
              <option value="Electric">Electric</option>
              <option value="Hybrid">Hybrid</option>
              <option value="CNG">CNG</option>
              <option value="LPG">LPG</option>
            </select>

            <div className="flex items-center space-x-2">
              <FunnelIcon className="h-4 w-4 text-gray-400" />
              <span className="text-sm text-gray-600">{cars.length} cars</span>
            </div>
          </div>
        </div>
      </div>

      {/* Cars Table */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-8">
        <div className="bg-white shadow-sm rounded-xl border border-gray-200 overflow-hidden">
          <div className="overflow-x-auto">
            <table className="min-w-full divide-y divide-gray-200">
              <thead className="bg-gray-50">
                <tr>
                  <th 
                    className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
                    onClick={() => handleSort('model')}
                  >
                    <div className="flex items-center space-x-1">
                      <span>Vehicle</span>
                      {getSortIcon('model')}
                    </div>
                  </th>
                  <th 
                    className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
                    onClick={() => handleSort('asking_price')}
                  >
                    <div className="flex items-center space-x-1">
                      <span>Price</span>
                      {getSortIcon('asking_price')}
                    </div>
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Details
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Quality & Priority
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Seller
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Status
                  </th>
                  <th 
                    className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
                    onClick={() => handleSort('created_at')}
                  >
                    <div className="flex items-center space-x-1">
                      <span>Added</span>
                      {getSortIcon('created_at')}
                    </div>
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Actions
                  </th>
                </tr>
              </thead>
              <tbody className="bg-white divide-y divide-gray-200">
                {cars.map((car) => (
                  <tr key={car.id} className="hover:bg-gray-50">
                    <td className="px-6 py-4 whitespace-nowrap">
                      <div className="flex items-center">
                        <div className="flex-shrink-0 h-16 w-16">
                          <img
                            className="h-16 w-16 rounded-lg object-cover"
                            src={car.primary_image_url}
                            alt={`${car.brand.name} ${car.model}`}
                            onError={(e) => {
                              (e.target as HTMLImageElement).src = '/images/default-used-car.jpg';
                            }}
                          />
                        </div>
                        <div className="ml-4">
                          <div className="text-sm font-medium text-[#172b16]">
                            {car.brand.name} {car.model}
                          </div>
                          {car.variant && (
                            <div className="text-sm text-gray-500">{car.variant}</div>
                          )}
                          <div className="text-sm text-gray-500">
                            {car.manufacture_year} • {car.fuel_type}
                          </div>
                        </div>
                      </div>
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap">
                      <div className="text-sm font-bold text-[#172b16]">{car.formatted_price}</div>
                      {car.deal_quality && (
                        <div className="mt-1">
                          {getDealQualityBadge(car.deal_quality)}
                        </div>
                      )}
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                      <div>{car.transmission_type} • {car.number_of_owners} owner(s)</div>
                      <div>{Math.round(car.odometer_reading / 1000)}k km</div>
                      {car.accident_free && (
                        <div className="text-green-600 text-xs">✓ Accident Free</div>
                      )}
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap">
                      <div className="space-y-1">
                        {car.deal_quality && getDealQualityBadge(car.deal_quality)}
                        {car.priority_score && (
                          <div className="text-xs text-[#116338] font-medium">
                            Priority: {car.priority_score}/100
                          </div>
                        )}
                        {car.condition_grade && (
                          <div className="text-xs text-blue-600">
                            Condition: {car.condition_grade}
                          </div>
                        )}
                        {car.latest_inspection && (
                          <div className="text-xs text-purple-600">
                            Inspection: {car.latest_inspection.overall_condition}/10
                          </div>
                        )}
                        {car.active_warranty && (
                          <div className="text-xs text-orange-600">
                            ✓ {car.active_warranty.warranty_type}
                          </div>
                        )}
                        {car.seller.verified_seller && (
                          <div className="text-xs text-green-600">✓ Verified Seller</div>
                        )}
                      </div>
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap">
                      <div className="text-sm font-medium text-[#172b16]">
                        {car.seller.primary_contact_person}
                      </div>
                      <div className="text-sm text-gray-500">{car.seller.seller_type}</div>
                      <div className="text-sm text-gray-500">
                        {car.seller.city}, {car.seller.state_province}
                      </div>
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap">
                      {getStatusBadge(car.status)}
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                      {new Date(car.created_at).toLocaleDateString()}
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap text-sm font-medium">
                      <div className="flex items-center space-x-2">
                        <button
                          onClick={() => handleViewCar(car)}
                          className="text-[#116338] hover:text-[#0d4e2a]"
                          title="View Car on Website"
                        >
                          <EyeIcon className="h-4 w-4" />
                        </button>
                        <button
                          onClick={() => window.location.href = `/admin/used-cars-v2/${car.id}/edit`}
                          className="text-blue-600 hover:text-blue-900"
                          title="Edit"
                        >
                          <PencilIcon className="h-4 w-4" />
                        </button>
                        <button
                          onClick={() => handleDelete(car.id)}
                          disabled={actionLoading === car.id}
                          className="text-red-600 hover:text-red-900 disabled:opacity-50"
                          title="Delete"
                        >
                          <TrashIcon className="h-4 w-4" />
                        </button>
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
            
            {cars.length === 0 && !loading && (
              <div className="text-center py-8">
                <PhotoIcon className="mx-auto h-12 w-12 text-gray-400" />
                <h3 className="mt-2 text-sm font-medium text-gray-900">No used cars found</h3>
                <p className="mt-1 text-sm text-gray-500">Get started by adding a new used car listing.</p>
                <div className="mt-6">
                  <button
                    onClick={() => window.location.href = '/admin/used-cars-v2/new'}
                    className="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-[#116338] hover:bg-[#0d4e2a] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#116338]"
                  >
                    <PlusIcon className="h-4 w-4 mr-2" />
                    Add Used Car
                  </button>
                </div>
              </div>
            )}
          </div>

          {/* Pagination */}
          {totalPages > 1 && (
            <div className="bg-white px-4 py-3 flex items-center justify-between border-t border-gray-200 sm:px-6">
              <div className="flex-1 flex justify-between sm:hidden">
                <button
                  onClick={() => setCurrentPage(Math.max(1, currentPage - 1))}
                  disabled={currentPage === 1}
                  className="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50"
                >
                  Previous
                </button>
                <button
                  onClick={() => setCurrentPage(Math.min(totalPages, currentPage + 1))}
                  disabled={currentPage === totalPages}
                  className="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50"
                >
                  Next
                </button>
              </div>
              <div className="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                <div>
                  <p className="text-sm text-gray-700">
                    Showing page <span className="font-medium">{currentPage}</span> of{' '}
                    <span className="font-medium">{totalPages}</span>
                  </p>
                </div>
                <div>
                  <nav className="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                    <button
                      onClick={() => setCurrentPage(Math.max(1, currentPage - 1))}
                      disabled={currentPage === 1}
                      className="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 disabled:opacity-50"
                    >
                      Previous
                    </button>
                    <button
                      onClick={() => setCurrentPage(Math.min(totalPages, currentPage + 1))}
                      disabled={currentPage === totalPages}
                      className="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 disabled:opacity-50"
                    >
                      Next
                    </button>
                  </nav>
                </div>
              </div>
            </div>
          )}
        </div>
      </div>
    </div>
  );
};

export default UsedCarsDashboard;