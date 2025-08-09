import React, { useState, useEffect } from 'react';
import { 
  PhotoIcon,
  DocumentIcon,
  XMarkIcon,
  CheckIcon,
  InformationCircleIcon,
  ChevronDownIcon
} from '@heroicons/react/24/outline';
import toast from 'react-hot-toast';

interface Brand {
  id: number;
  name: string;
}

interface BodyType {
  id: number;
  name: string;
}

interface UsedCarFormData {
  // Basic Vehicle Info
  brand_id: string;
  model: string;
  variant: string;
  manufacture_year: string;
  registration_year: string;
  registration_province: string;
  registration_number: string;
  
  // Physical Characteristics
  exterior_color: string;
  interior_color: string;
  body_type_id: string;
  fuel_type: string;
  transmission_type: string;
  drivetrain: string;
  
  // Engine Details
  engine_displacement: string;
  engine_power_hp: string;
  engine_torque_nm: string;
  
  // Condition & Usage
  odometer_reading: string;
  number_of_owners: string;
  accident_free: boolean;
  service_history: string;
  accident_history: string;
  
  // Pricing
  asking_price: string;
  negotiable: boolean;
  minimum_acceptable_price: string;
  
  // Financing
  loan_available: boolean;
  finance_partners: string;
  exchange_offer: boolean;
  
  // Seller Information
  seller: {
    seller_type: string;
    // Individual Fields
    primary_contact_person: string;
    primary_phone: string;
    email: string;
    city: string;
    state_province: string;
    
    // Business Fields
    business_name?: string;
    license_number?: string;
    business_address?: string;
    business_city?: string;
    business_state?: string;
    years_in_business?: string;
    inventory_size?: string;
    certifications?: string;
  };

  // Features Information
  features: {
    safety_features: string;
    comfort_features: string;
    technology_features: string;
    exterior_features: string;
    interior_features: string;
    performance_features: string;
  };

  // Inspection Information
  inspection: {
    inspection_type: string;
    inspector_name: string;
    inspection_date: string;
    overall_condition: string;
    exterior_condition: string;
    interior_condition: string;
    engine_condition: string;
    transmission_condition: string;
    suspension_condition: string;
    brake_condition: string;
    tire_condition: string;
    inspection_report: string;
    estimated_repair_cost: string;
  };

  // Warranty Information
  warranty: {
    warranty_available: boolean;
    warranty_type: string;
    warranty_provider: string;
    warranty_duration_months: string;
    warranty_coverage: string;
    warranty_start_date: string;
    warranty_transferable: boolean;
  };
}

interface UsedCarFormProps {
  carId?: number;
  onSubmit?: (data: UsedCarFormData) => void;
  onCancel?: () => void;
}

const UsedCarForm: React.FC<UsedCarFormProps> = ({ carId, onSubmit, onCancel }) => {
  const [formData, setFormData] = useState<UsedCarFormData>({
    brand_id: '',
    model: '',
    variant: '',
    manufacture_year: '',
    registration_year: '',
    registration_province: '',
    registration_number: '',
    exterior_color: '',
    interior_color: '',
    body_type_id: '',
    fuel_type: '',
    transmission_type: '',
    drivetrain: '',
    engine_displacement: '',
    engine_power_hp: '',
    engine_torque_nm: '',
    odometer_reading: '',
    number_of_owners: '1',
    accident_free: true,
    service_history: '',
    accident_history: '',
    asking_price: '',
    negotiable: true,
    minimum_acceptable_price: '',
    loan_available: false,
    finance_partners: '',
    exchange_offer: false,
    seller: {
      seller_type: '',
      primary_contact_person: '',
      primary_phone: '',
      email: '',
      city: '',
      state_province: '',
    },
    features: {
      safety_features: '',
      comfort_features: '',
      technology_features: '',
      exterior_features: '',
      interior_features: '',
      performance_features: ''
    },
    inspection: {
      inspection_type: '',
      inspector_name: '',
      inspection_date: '',
      overall_condition: '',
      exterior_condition: '',
      interior_condition: '',
      engine_condition: '',
      transmission_condition: '',
      suspension_condition: '',
      brake_condition: '',
      tire_condition: '',
      inspection_report: '',
      estimated_repair_cost: ''
    },
    warranty: {
      warranty_available: false,
      warranty_type: '',
      warranty_provider: '',
      warranty_duration_months: '',
      warranty_coverage: '',
      warranty_start_date: '',
      warranty_transferable: false
    }
  });

  const [brands, setBrands] = useState<Brand[]>([]);
  const [bodyTypes, setBodyTypes] = useState<BodyType[]>([]);
  const [loading, setLoading] = useState(false);
  const [submitting, setSubmitting] = useState(false);

  const sellerTypes = [
    { value: 'Individual', label: 'Individual Seller' },
    { value: 'Dealer', label: 'Authorized Dealer' },
    { value: 'Showroom', label: 'Multi-Brand Showroom' },
    { value: 'Franchise', label: 'Franchise Dealer' },
    { value: 'Multi-Brand', label: 'Multi-Brand Dealer' },
  ];

  const fuelTypes = ['Petrol', 'Diesel', 'Electric', 'Hybrid', 'Plug-in Hybrid', 'CNG', 'LPG'];
  const transmissionTypes = ['Manual', 'Automatic', 'CVT', 'Semi-Automatic', 'Dual-Clutch'];
  const drivetrainTypes = ['FWD', 'RWD', 'AWD', '4WD'];

  useEffect(() => {
    fetchDropdownData();
    if (carId) {
      fetchCarData();
    }
  }, [carId]);

  const fetchDropdownData = async () => {
    try {
      const [brandsRes, bodyTypesRes] = await Promise.all([
        fetch('/api/v1/admin/brands', {
          headers: { 'Authorization': `Bearer ${localStorage.getItem('token')}` }
        }),
        fetch('/api/v1/admin/body-types', {
          headers: { 'Authorization': `Bearer ${localStorage.getItem('token')}` }
        })
      ]);

      if (brandsRes.ok) {
        const brandsData = await brandsRes.json();
        setBrands(brandsData.data || []);
      }

      if (bodyTypesRes.ok) {
        const bodyTypesData = await bodyTypesRes.json();
        setBodyTypes(bodyTypesData.data || []);
      }
    } catch (error) {
      console.error('Error fetching dropdown data:', error);
    }
  };

  const fetchCarData = async () => {
    if (!carId) return;
    
    try {
      setLoading(true);
      const response = await fetch(`/api/v1/admin/used-cars/${carId}`, {
        headers: {
          'Authorization': `Bearer ${localStorage.getItem('token')}`,
          'Accept': 'application/json',
        }
      });

      if (!response.ok) throw new Error('Failed to fetch car data');
      
      const data = await response.json();
      if (data.success) {
        // Map API data to form structure
        const car = data.data;
        setFormData({
          ...formData,
          brand_id: car.brand_id?.toString() || '',
          model: car.model || '',
          variant: car.variant || '',
          manufacture_year: car.manufacture_year?.toString() || '',
          registration_year: car.registration_year?.toString() || '',
          registration_province: car.registration_province || '',
          registration_number: car.registration_number || '',
          exterior_color: car.exterior_color || '',
          interior_color: car.interior_color || '',
          body_type_id: car.body_type_id?.toString() || '',
          fuel_type: car.fuel_type || '',
          transmission_type: car.transmission_type || '',
          drivetrain: car.drivetrain || '',
          engine_displacement: car.engine_displacement?.toString() || '',
          engine_power_hp: car.engine_power_hp?.toString() || '',
          engine_torque_nm: car.engine_torque_nm?.toString() || '',
          odometer_reading: car.odometer_reading?.toString() || '',
          number_of_owners: car.number_of_owners?.toString() || '1',
          accident_free: car.accident_free ?? true,
          service_history: car.service_history || '',
          accident_history: car.accident_history || '',
          asking_price: car.asking_price?.toString() || '',
          negotiable: car.negotiable ?? true,
          minimum_acceptable_price: car.minimum_acceptable_price?.toString() || '',
          loan_available: car.loan_available ?? false,
          finance_partners: car.finance_partners || '',
          exchange_offer: car.exchange_offer ?? false,
          seller: {
            seller_type: car.seller?.seller_type || '',
            primary_contact_person: car.seller?.primary_contact_person || '',
            primary_phone: car.seller?.primary_phone || '',
            email: car.seller?.email || '',
            city: car.seller?.city || '',
            state_province: car.seller?.state_province || '',
            business_name: car.seller?.business_name || '',
            license_number: car.seller?.license_number || '',
            business_address: car.seller?.business_address || '',
            business_city: car.seller?.business_city || '',
            business_state: car.seller?.business_state || '',
            years_in_business: car.seller?.years_in_business?.toString() || '',
            inventory_size: car.seller?.inventory_size?.toString() || '',
            certifications: car.seller?.certifications || '',
          },
          features: {
            safety_features: car.features?.safety_features || '',
            comfort_features: car.features?.comfort_features || '',
            technology_features: car.features?.technology_features || '',
            exterior_features: car.features?.exterior_features || '',
            interior_features: car.features?.interior_features || '',
            performance_features: car.features?.performance_features || ''
          },
          inspection: {
            inspection_type: car.latest_inspection?.inspection_type || car.inspection?.inspection_type || '',
            inspector_name: car.latest_inspection?.inspector_name || car.inspection?.inspector_name || '',
            inspection_date: car.latest_inspection?.inspection_date || car.inspection?.inspection_date || '',
            overall_condition: car.latest_inspection?.overall_condition?.toString() || car.inspection?.overall_condition || '',
            exterior_condition: car.latest_inspection?.exterior_condition?.toString() || car.inspection?.exterior_condition || '',
            interior_condition: car.latest_inspection?.interior_condition?.toString() || car.inspection?.interior_condition || '',
            engine_condition: car.latest_inspection?.engine_condition?.toString() || car.inspection?.engine_condition || '',
            transmission_condition: car.latest_inspection?.transmission_condition?.toString() || car.inspection?.transmission_condition || '',
            suspension_condition: car.latest_inspection?.suspension_condition?.toString() || car.inspection?.suspension_condition || '',
            brake_condition: car.latest_inspection?.brake_condition?.toString() || car.inspection?.brake_condition || '',
            tire_condition: car.latest_inspection?.tire_condition?.toString() || car.inspection?.tire_condition || '',
            inspection_report: car.latest_inspection?.inspection_report || car.inspection?.inspection_report || '',
            estimated_repair_cost: car.latest_inspection?.estimated_repair_cost?.toString() || car.inspection?.estimated_repair_cost || ''
          },
          warranty: {
            warranty_available: car.active_warranty ? true : (car.warranty?.warranty_available ?? false),
            warranty_type: car.active_warranty?.warranty_type || car.warranty?.warranty_type || '',
            warranty_provider: car.active_warranty?.warranty_provider || car.warranty?.warranty_provider || '',
            warranty_duration_months: car.active_warranty?.warranty_duration_months?.toString() || car.warranty?.warranty_duration_months || '',
            warranty_coverage: car.active_warranty?.warranty_coverage || car.warranty?.warranty_coverage || '',
            warranty_start_date: car.active_warranty?.warranty_start_date || car.warranty?.warranty_start_date || '',
            warranty_transferable: car.active_warranty?.warranty_transferable ?? (car.warranty?.warranty_transferable ?? false)
          }
        });
      }
    } catch (error) {
      console.error('Error fetching car data:', error);
      toast.error('Failed to load car data');
    } finally {
      setLoading(false);
    }
  };

  const handleInputChange = (field: string, value: any, section?: string) => {
    if (section === 'seller') {
      setFormData(prev => ({
        ...prev,
        seller: {
          ...prev.seller,
          [field]: value
        }
      }));
    } else if (section === 'features') {
      setFormData(prev => ({
        ...prev,
        features: {
          ...prev.features,
          [field]: value
        }
      }));
    } else if (section === 'inspection') {
      setFormData(prev => ({
        ...prev,
        inspection: {
          ...prev.inspection,
          [field]: value
        }
      }));
    } else if (section === 'warranty') {
      setFormData(prev => ({
        ...prev,
        warranty: {
          ...prev.warranty,
          [field]: value
        }
      }));
    } else {
      setFormData(prev => ({
        ...prev,
        [field]: value
      }));
    }
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    
    if (submitting) return;
    
    // Basic validation
    if (!formData.brand_id || !formData.model || !formData.asking_price) {
      toast.error('Please fill in all required fields');
      return;
    }

    if (!formData.seller.seller_type || !formData.seller.primary_contact_person) {
      toast.error('Please complete seller information');
      return;
    }

    setSubmitting(true);

    try {
      const url = carId ? `/api/v1/admin/used-cars/${carId}` : '/api/v1/admin/used-cars';
      const method = carId ? 'PUT' : 'POST';

      const response = await fetch(url, {
        method,
        headers: {
          'Authorization': `Bearer ${localStorage.getItem('token')}`,
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: JSON.stringify(formData)
      });

      const data = await response.json();
      
      if (data.success) {
        toast.success(carId ? 'Used car updated successfully' : 'Used car created successfully');
        if (onSubmit) {
          onSubmit(formData);
        } else {
          // Navigate back to list
          window.location.href = '/admin/used-cars-v2';
        }
      } else {
        if (data.errors) {
          // Handle validation errors
          Object.values(data.errors).flat().forEach((error: any) => {
            toast.error(error);
          });
        } else {
          toast.error(data.message || 'Operation failed');
        }
      }
    } catch (error) {
      console.error('Error submitting form:', error);
      toast.error('An error occurred while saving');
    } finally {
      setSubmitting(false);
    }
  };

  const isBusinessType = () => {
    return formData.seller.seller_type && formData.seller.seller_type !== 'Individual';
  };

  if (loading) {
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
                <h1 className="text-2xl font-bold text-[#172b16]">
                  {carId ? 'Edit Used Car' : 'Add New Used Car'}
                </h1>
                <p className="mt-1 text-sm text-gray-600">
                  {carId ? 'Update used car information' : 'Create a new used car listing'}
                </p>
              </div>
              <div className="flex space-x-3">
                <button
                  onClick={onCancel || (() => window.location.href = '/admin/used-cars-v2')}
                  type="button"
                  className="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#116338]"
                >
                  Cancel
                </button>
                <button
                  onClick={handleSubmit}
                  disabled={submitting}
                  className="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-[#116338] hover:bg-[#0d4e2a] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#116338] disabled:opacity-50"
                >
                  {submitting && <div className="animate-spin rounded-full h-4 w-4 border-b-2 border-white mr-2"></div>}
                  {carId ? 'Update Car' : 'Create Car'}
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <form onSubmit={handleSubmit} className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div className="space-y-8">
          {/* Basic Vehicle Information */}
          <div className="bg-white shadow rounded-lg">
            <div className="px-6 py-4 border-b border-gray-200">
              <h3 className="text-lg font-medium text-[#172b16]">Basic Vehicle Information</h3>
              <p className="mt-1 text-sm text-gray-600">Essential details about the vehicle</p>
            </div>
            <div className="px-6 py-4 space-y-6">
              <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Brand *
                  </label>
                  <select
                    value={formData.brand_id}
                    onChange={(e) => handleInputChange('brand_id', e.target.value)}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    required
                  >
                    <option value="">Select Brand</option>
                    {brands.map((brand) => (
                      <option key={brand.id} value={brand.id}>
                        {brand.name}
                      </option>
                    ))}
                  </select>
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Model *
                  </label>
                  <input
                    type="text"
                    value={formData.model}
                    onChange={(e) => handleInputChange('model', e.target.value)}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="e.g., Civic, Swift, City"
                    required
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Variant
                  </label>
                  <input
                    type="text"
                    value={formData.variant}
                    onChange={(e) => handleInputChange('variant', e.target.value)}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="e.g., VTi, ZXi, EXi"
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Manufacture Year *
                  </label>
                  <select
                    value={formData.manufacture_year}
                    onChange={(e) => handleInputChange('manufacture_year', e.target.value)}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    required
                  >
                    <option value="">Select Year</option>
                    {Array.from({length: new Date().getFullYear() - 1989}, (_, i) => new Date().getFullYear() - i).map(year => (
                      <option key={year} value={year}>{year}</option>
                    ))}
                  </select>
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Registration Year *
                  </label>
                  <select
                    value={formData.registration_year}
                    onChange={(e) => handleInputChange('registration_year', e.target.value)}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    required
                  >
                    <option value="">Select Year</option>
                    {Array.from({length: new Date().getFullYear() - 1989}, (_, i) => new Date().getFullYear() - i).map(year => (
                      <option key={year} value={year}>{year}</option>
                    ))}
                  </select>
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Body Type *
                  </label>
                  <select
                    value={formData.body_type_id}
                    onChange={(e) => handleInputChange('body_type_id', e.target.value)}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    required
                  >
                    <option value="">Select Body Type</option>
                    {bodyTypes.map((type) => (
                      <option key={type.id} value={type.id}>
                        {type.name}
                      </option>
                    ))}
                  </select>
                </div>
              </div>

              <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Registration Province *
                  </label>
                  <input
                    type="text"
                    value={formData.registration_province}
                    onChange={(e) => handleInputChange('registration_province', e.target.value)}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="e.g., Bagmati, Gandaki, Lumbini"
                    required
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Registration Number *
                  </label>
                  <input
                    type="text"
                    value={formData.registration_number}
                    onChange={(e) => handleInputChange('registration_number', e.target.value)}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="e.g., BA 2 PA 1234"
                    required
                  />
                </div>
              </div>
            </div>
          </div>

          {/* Vehicle Specifications */}
          <div className="bg-white shadow rounded-lg">
            <div className="px-6 py-4 border-b border-gray-200">
              <h3 className="text-lg font-medium text-[#172b16]">Vehicle Specifications</h3>
              <p className="mt-1 text-sm text-gray-600">Technical and physical characteristics</p>
            </div>
            <div className="px-6 py-4 space-y-6">
              <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Exterior Color *
                  </label>
                  <input
                    type="text"
                    value={formData.exterior_color}
                    onChange={(e) => handleInputChange('exterior_color', e.target.value)}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="e.g., White, Black, Silver"
                    required
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Interior Color
                  </label>
                  <input
                    type="text"
                    value={formData.interior_color}
                    onChange={(e) => handleInputChange('interior_color', e.target.value)}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="e.g., Black, Beige, Gray"
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Fuel Type *
                  </label>
                  <select
                    value={formData.fuel_type}
                    onChange={(e) => handleInputChange('fuel_type', e.target.value)}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    required
                  >
                    <option value="">Select Fuel Type</option>
                    {fuelTypes.map((type) => (
                      <option key={type} value={type}>{type}</option>
                    ))}
                  </select>
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Transmission *
                  </label>
                  <select
                    value={formData.transmission_type}
                    onChange={(e) => handleInputChange('transmission_type', e.target.value)}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    required
                  >
                    <option value="">Select Transmission</option>
                    {transmissionTypes.map((type) => (
                      <option key={type} value={type}>{type}</option>
                    ))}
                  </select>
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Drivetrain
                  </label>
                  <select
                    value={formData.drivetrain}
                    onChange={(e) => handleInputChange('drivetrain', e.target.value)}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                  >
                    <option value="">Select Drivetrain</option>
                    {drivetrainTypes.map((type) => (
                      <option key={type} value={type}>{type}</option>
                    ))}
                  </select>
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Odometer Reading (km) *
                  </label>
                  <input
                    type="number"
                    value={formData.odometer_reading}
                    onChange={(e) => handleInputChange('odometer_reading', e.target.value)}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="e.g., 50000"
                    min="0"
                    required
                  />
                </div>
              </div>

              <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Engine Displacement (L)
                  </label>
                  <input
                    type="number"
                    step="0.1"
                    value={formData.engine_displacement}
                    onChange={(e) => handleInputChange('engine_displacement', e.target.value)}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="e.g., 1.5"
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Engine Power (HP)
                  </label>
                  <input
                    type="number"
                    value={formData.engine_power_hp}
                    onChange={(e) => handleInputChange('engine_power_hp', e.target.value)}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="e.g., 120"
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Engine Torque (Nm)
                  </label>
                  <input
                    type="number"
                    value={formData.engine_torque_nm}
                    onChange={(e) => handleInputChange('engine_torque_nm', e.target.value)}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="e.g., 145"
                  />
                </div>
              </div>
            </div>
          </div>

          {/* Pricing Information */}
          <div className="bg-white shadow rounded-lg">
            <div className="px-6 py-4 border-b border-gray-200">
              <h3 className="text-lg font-medium text-[#172b16]">Pricing & Financial Details</h3>
              <p className="mt-1 text-sm text-gray-600">Price and financing options</p>
            </div>
            <div className="px-6 py-4 space-y-6">
              <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Asking Price (NPR) *
                  </label>
                  <input
                    type="number"
                    value={formData.asking_price}
                    onChange={(e) => handleInputChange('asking_price', e.target.value)}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="e.g., 2500000"
                    min="0"
                    required
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Minimum Acceptable Price (NPR)
                  </label>
                  <input
                    type="number"
                    value={formData.minimum_acceptable_price}
                    onChange={(e) => handleInputChange('minimum_acceptable_price', e.target.value)}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="e.g., 2300000"
                    min="0"
                  />
                </div>
              </div>

              <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div className="flex items-center space-x-3">
                  <input
                    type="checkbox"
                    checked={formData.negotiable}
                    onChange={(e) => handleInputChange('negotiable', e.target.checked)}
                    className="h-4 w-4 text-[#116338] focus:ring-[#116338] border-gray-300 rounded"
                  />
                  <label className="text-sm font-medium text-gray-700">Price is negotiable</label>
                </div>

                <div className="flex items-center space-x-3">
                  <input
                    type="checkbox"
                    checked={formData.loan_available}
                    onChange={(e) => handleInputChange('loan_available', e.target.checked)}
                    className="h-4 w-4 text-[#116338] focus:ring-[#116338] border-gray-300 rounded"
                  />
                  <label className="text-sm font-medium text-gray-700">Loan facility available</label>
                </div>
              </div>

              <div className="flex items-center space-x-3">
                <input
                  type="checkbox"
                  checked={formData.exchange_offer}
                  onChange={(e) => handleInputChange('exchange_offer', e.target.checked)}
                  className="h-4 w-4 text-[#116338] focus:ring-[#116338] border-gray-300 rounded"
                />
                <label className="text-sm font-medium text-gray-700">Exchange offer available</label>
              </div>
            </div>
          </div>

          {/* Seller Information */}
          <div className="bg-white shadow rounded-lg">
            <div className="px-6 py-4 border-b border-gray-200">
              <h3 className="text-lg font-medium text-[#172b16]">Seller Information</h3>
              <p className="mt-1 text-sm text-gray-600">Details about the person or business selling this car</p>
            </div>
            <div className="px-6 py-4 space-y-6">
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-2">
                  Seller Type *
                </label>
                <select
                  value={formData.seller.seller_type}
                  onChange={(e) => handleInputChange('seller_type', e.target.value, 'seller')}
                  className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                  required
                >
                  <option value="">Select Seller Type</option>
                  {sellerTypes.map((type) => (
                    <option key={type.value} value={type.value}>{type.label}</option>
                  ))}
                </select>
              </div>

              {/* Business Name - Only for business types */}
              {isBusinessType() && (
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Business Name *
                  </label>
                  <input
                    type="text"
                    value={formData.seller.business_name || ''}
                    onChange={(e) => handleInputChange('business_name', e.target.value, 'seller')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="e.g., ABC Motors Pvt Ltd"
                    required={isBusinessType()}
                  />
                </div>
              )}

              {/* Contact Information */}
              <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Contact Person Name *
                  </label>
                  <input
                    type="text"
                    value={formData.seller.primary_contact_person}
                    onChange={(e) => handleInputChange('primary_contact_person', e.target.value, 'seller')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="e.g., John Doe"
                    required
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Phone Number *
                  </label>
                  <input
                    type="tel"
                    value={formData.seller.primary_phone}
                    onChange={(e) => handleInputChange('primary_phone', e.target.value, 'seller')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="e.g., +977-9841234567"
                    required
                  />
                </div>
              </div>

              <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Email
                  </label>
                  <input
                    type="email"
                    value={formData.seller.email}
                    onChange={(e) => handleInputChange('email', e.target.value, 'seller')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="e.g., seller@example.com"
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    City *
                  </label>
                  <input
                    type="text"
                    value={formData.seller.city}
                    onChange={(e) => handleInputChange('city', e.target.value, 'seller')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="e.g., Kathmandu"
                    required
                  />
                </div>
              </div>

              <div>
                <label className="block text-sm font-medium text-gray-700 mb-2">
                  State/Province *
                </label>
                <input
                  type="text"
                  value={formData.seller.state_province}
                  onChange={(e) => handleInputChange('state_province', e.target.value, 'seller')}
                  className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                  placeholder="e.g., Bagmati"
                  required
                />
              </div>

              {/* Business-specific fields */}
              {isBusinessType() && (
                <>
                  <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                      <label className="block text-sm font-medium text-gray-700 mb-2">
                        License Number
                      </label>
                      <input
                        type="text"
                        value={formData.seller.license_number || ''}
                        onChange={(e) => handleInputChange('license_number', e.target.value, 'seller')}
                        className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                        placeholder="e.g., DL123456789"
                      />
                    </div>

                    <div>
                      <label className="block text-sm font-medium text-gray-700 mb-2">
                        Years in Business
                      </label>
                      <input
                        type="number"
                        value={formData.seller.years_in_business || ''}
                        onChange={(e) => handleInputChange('years_in_business', e.target.value, 'seller')}
                        className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                        placeholder="e.g., 5"
                        min="0"
                      />
                    </div>
                  </div>

                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-2">
                      Business Address
                    </label>
                    <textarea
                      value={formData.seller.business_address || ''}
                      onChange={(e) => handleInputChange('business_address', e.target.value, 'seller')}
                      className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                      rows={2}
                      placeholder="e.g., New Road, Kathmandu"
                    />
                  </div>
                </>
              )}
            </div>
          </div>

          {/* Features Information */}
          <div className="bg-white shadow rounded-lg">
            <div className="px-6 py-4 border-b border-gray-200">
              <h3 className="text-lg font-medium text-[#172b16]">Vehicle Features</h3>
              <p className="mt-1 text-sm text-gray-600">Car features and equipment details</p>
            </div>
            <div className="px-6 py-4 space-y-6">
              <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Safety Features
                  </label>
                  <textarea
                    value={formData.features.safety_features}
                    onChange={(e) => handleInputChange('safety_features', e.target.value, 'features')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    rows={3}
                    placeholder="e.g., ABS, Airbags, ESP, etc."
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Comfort Features
                  </label>
                  <textarea
                    value={formData.features.comfort_features}
                    onChange={(e) => handleInputChange('comfort_features', e.target.value, 'features')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    rows={3}
                    placeholder="e.g., AC, Power Steering, Seat Adjustment, etc."
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Technology Features
                  </label>
                  <textarea
                    value={formData.features.technology_features}
                    onChange={(e) => handleInputChange('technology_features', e.target.value, 'features')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    rows={3}
                    placeholder="e.g., Touchscreen, Bluetooth, Navigation, etc."
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Exterior Features
                  </label>
                  <textarea
                    value={formData.features.exterior_features}
                    onChange={(e) => handleInputChange('exterior_features', e.target.value, 'features')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    rows={3}
                    placeholder="e.g., Alloy Wheels, Sunroof, LED Lights, etc."
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Interior Features
                  </label>
                  <textarea
                    value={formData.features.interior_features}
                    onChange={(e) => handleInputChange('interior_features', e.target.value, 'features')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    rows={3}
                    placeholder="e.g., Leather Seats, Dashboard, etc."
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Performance Features
                  </label>
                  <textarea
                    value={formData.features.performance_features}
                    onChange={(e) => handleInputChange('performance_features', e.target.value, 'features')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    rows={3}
                    placeholder="e.g., Turbo, Sport Mode, Traction Control, etc."
                  />
                </div>
              </div>
            </div>
          </div>

          {/* Inspection Information */}
          <div className="bg-white shadow rounded-lg">
            <div className="px-6 py-4 border-b border-gray-200">
              <h3 className="text-lg font-medium text-[#172b16]">Vehicle Inspection</h3>
              <p className="mt-1 text-sm text-gray-600">Professional inspection and condition assessment</p>
            </div>
            <div className="px-6 py-4 space-y-6">
              <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Inspection Type
                  </label>
                  <select
                    value={formData.inspection.inspection_type}
                    onChange={(e) => handleInputChange('inspection_type', e.target.value, 'inspection')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                  >
                    <option value="">Select Inspection Type</option>
                    <option value="Pre-Purchase">Pre-Purchase</option>
                    <option value="Dealer">Dealer Inspection</option>
                    <option value="Third-Party">Third-Party</option>
                    <option value="Self-Assessment">Self-Assessment</option>
                  </select>
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Inspector Name
                  </label>
                  <input
                    type="text"
                    value={formData.inspection.inspector_name}
                    onChange={(e) => handleInputChange('inspector_name', e.target.value, 'inspection')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="e.g., John Mechanic"
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Inspection Date
                  </label>
                  <input
                    type="date"
                    value={formData.inspection.inspection_date}
                    onChange={(e) => handleInputChange('inspection_date', e.target.value, 'inspection')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                  />
                </div>
              </div>

              <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Overall Condition (1-10)
                  </label>
                  <input
                    type="number"
                    min="1"
                    max="10"
                    value={formData.inspection.overall_condition}
                    onChange={(e) => handleInputChange('overall_condition', e.target.value, 'inspection')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="8"
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Exterior (1-10)
                  </label>
                  <input
                    type="number"
                    min="1"
                    max="10"
                    value={formData.inspection.exterior_condition}
                    onChange={(e) => handleInputChange('exterior_condition', e.target.value, 'inspection')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="8"
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Interior (1-10)
                  </label>
                  <input
                    type="number"
                    min="1"
                    max="10"
                    value={formData.inspection.interior_condition}
                    onChange={(e) => handleInputChange('interior_condition', e.target.value, 'inspection')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="7"
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Engine (1-10)
                  </label>
                  <input
                    type="number"
                    min="1"
                    max="10"
                    value={formData.inspection.engine_condition}
                    onChange={(e) => handleInputChange('engine_condition', e.target.value, 'inspection')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="9"
                  />
                </div>
              </div>

              <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Transmission (1-10)
                  </label>
                  <input
                    type="number"
                    min="1"
                    max="10"
                    value={formData.inspection.transmission_condition}
                    onChange={(e) => handleInputChange('transmission_condition', e.target.value, 'inspection')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="8"
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Suspension (1-10)
                  </label>
                  <input
                    type="number"
                    min="1"
                    max="10"
                    value={formData.inspection.suspension_condition}
                    onChange={(e) => handleInputChange('suspension_condition', e.target.value, 'inspection')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="7"
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Brakes (1-10)
                  </label>
                  <input
                    type="number"
                    min="1"
                    max="10"
                    value={formData.inspection.brake_condition}
                    onChange={(e) => handleInputChange('brake_condition', e.target.value, 'inspection')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="8"
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Tires (1-10)
                  </label>
                  <input
                    type="number"
                    min="1"
                    max="10"
                    value={formData.inspection.tire_condition}
                    onChange={(e) => handleInputChange('tire_condition', e.target.value, 'inspection')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="6"
                  />
                </div>
              </div>

              <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Inspection Report
                  </label>
                  <textarea
                    value={formData.inspection.inspection_report}
                    onChange={(e) => handleInputChange('inspection_report', e.target.value, 'inspection')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    rows={4}
                    placeholder="Detailed inspection notes and observations..."
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Estimated Repair Cost (NPR)
                  </label>
                  <input
                    type="number"
                    min="0"
                    value={formData.inspection.estimated_repair_cost}
                    onChange={(e) => handleInputChange('estimated_repair_cost', e.target.value, 'inspection')}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    placeholder="50000"
                  />
                </div>
              </div>
            </div>
          </div>

          {/* Warranty Information */}
          <div className="bg-white shadow rounded-lg">
            <div className="px-6 py-4 border-b border-gray-200">
              <h3 className="text-lg font-medium text-[#172b16]">Warranty Information</h3>
              <p className="mt-1 text-sm text-gray-600">Vehicle warranty and coverage details</p>
            </div>
            <div className="px-6 py-4 space-y-6">
              <div className="flex items-center space-x-3">
                <input
                  type="checkbox"
                  checked={formData.warranty.warranty_available}
                  onChange={(e) => handleInputChange('warranty_available', e.target.checked, 'warranty')}
                  className="h-4 w-4 text-[#116338] focus:ring-[#116338] border-gray-300 rounded"
                />
                <label className="text-sm font-medium text-gray-700">Vehicle has warranty coverage</label>
              </div>

              {formData.warranty.warranty_available && (
                <>
                  <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <div>
                      <label className="block text-sm font-medium text-gray-700 mb-2">
                        Warranty Type *
                      </label>
                      <select
                        value={formData.warranty.warranty_type}
                        onChange={(e) => handleInputChange('warranty_type', e.target.value, 'warranty')}
                        className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                        required={formData.warranty.warranty_available}
                      >
                        <option value="">Select Warranty Type</option>
                        <option value="Manufacturer">Manufacturer Warranty</option>
                        <option value="Extended">Extended Warranty</option>
                        <option value="Third-Party">Third-Party Warranty</option>
                        <option value="Dealer">Dealer Warranty</option>
                      </select>
                    </div>

                    <div>
                      <label className="block text-sm font-medium text-gray-700 mb-2">
                        Warranty Provider
                      </label>
                      <input
                        type="text"
                        value={formData.warranty.warranty_provider}
                        onChange={(e) => handleInputChange('warranty_provider', e.target.value, 'warranty')}
                        className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                        placeholder="e.g., Toyota, CarGuard, etc."
                      />
                    </div>

                    <div>
                      <label className="block text-sm font-medium text-gray-700 mb-2">
                        Duration (Months)
                      </label>
                      <input
                        type="number"
                        min="0"
                        value={formData.warranty.warranty_duration_months}
                        onChange={(e) => handleInputChange('warranty_duration_months', e.target.value, 'warranty')}
                        className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                        placeholder="12"
                      />
                    </div>
                  </div>

                  <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                      <label className="block text-sm font-medium text-gray-700 mb-2">
                        Warranty Start Date
                      </label>
                      <input
                        type="date"
                        value={formData.warranty.warranty_start_date}
                        onChange={(e) => handleInputChange('warranty_start_date', e.target.value, 'warranty')}
                        className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                      />
                    </div>

                    <div className="flex items-center space-x-3">
                      <input
                        type="checkbox"
                        checked={formData.warranty.warranty_transferable}
                        onChange={(e) => handleInputChange('warranty_transferable', e.target.checked, 'warranty')}
                        className="h-4 w-4 text-[#116338] focus:ring-[#116338] border-gray-300 rounded"
                      />
                      <label className="text-sm font-medium text-gray-700">Warranty is transferable</label>
                    </div>
                  </div>

                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-2">
                      Warranty Coverage Details
                    </label>
                    <textarea
                      value={formData.warranty.warranty_coverage}
                      onChange={(e) => handleInputChange('warranty_coverage', e.target.value, 'warranty')}
                      className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                      rows={3}
                      placeholder="Describe what is covered under warranty..."
                    />
                  </div>
                </>
              )}
            </div>
          </div>

          {/* Additional Information */}
          <div className="bg-white shadow rounded-lg">
            <div className="px-6 py-4 border-b border-gray-200">
              <h3 className="text-lg font-medium text-[#172b16]">Additional Information</h3>
              <p className="mt-1 text-sm text-gray-600">History and condition details</p>
            </div>
            <div className="px-6 py-4 space-y-6">
              <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Number of Owners *
                  </label>
                  <select
                    value={formData.number_of_owners}
                    onChange={(e) => handleInputChange('number_of_owners', e.target.value)}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    required
                  >
                    {[1,2,3,4,5,6,7,8,9,10].map(num => (
                      <option key={num} value={num}>{num}</option>
                    ))}
                  </select>
                </div>

                <div className="flex items-center space-x-3">
                  <input
                    type="checkbox"
                    checked={formData.accident_free}
                    onChange={(e) => handleInputChange('accident_free', e.target.checked)}
                    className="h-4 w-4 text-[#116338] focus:ring-[#116338] border-gray-300 rounded"
                  />
                  <label className="text-sm font-medium text-gray-700">Accident free vehicle</label>
                </div>
              </div>

              <div>
                <label className="block text-sm font-medium text-gray-700 mb-2">
                  Service History
                </label>
                <textarea
                  value={formData.service_history}
                  onChange={(e) => handleInputChange('service_history', e.target.value)}
                  className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                  rows={3}
                  placeholder="Brief description of service history, maintenance records, etc."
                />
              </div>

              {!formData.accident_free && (
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Accident History
                  </label>
                  <textarea
                    value={formData.accident_history}
                    onChange={(e) => handleInputChange('accident_history', e.target.value)}
                    className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                    rows={3}
                    placeholder="Details about any accidents or damages"
                  />
                </div>
              )}
            </div>
          </div>

          {/* Form Actions */}
          <div className="flex justify-end space-x-3">
            <button
              onClick={onCancel || (() => window.location.href = '/admin/used-cars-v2')}
              type="button"
              className="inline-flex items-center px-6 py-3 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#116338]"
            >
              Cancel
            </button>
            <button
              type="submit"
              disabled={submitting}
              className="inline-flex items-center px-6 py-3 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-[#116338] hover:bg-[#0d4e2a] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#116338] disabled:opacity-50"
            >
              {submitting && <div className="animate-spin rounded-full h-4 w-4 border-b-2 border-white mr-2"></div>}
              {carId ? 'Update Car' : 'Create Car'}
            </button>
          </div>
        </div>
      </form>
    </div>
  );
};

export default UsedCarForm;